<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Cliente REST de la API de Google Gemini (generateContent).
 * La clave se lee de GEMINI_API_KEY y viaja solo en la cabecera x-goog-api-key;
 * nunca se guarda en la base de datos ni se muestra en la interfaz.
 */
class GeminiClient implements LanguageModelClient
{
    public function __construct(
        private readonly ?string $apiKey,
        private readonly string $modelName,
        private readonly string $baseUrl,
        private readonly int $timeoutSeconds,
        private readonly int $maxOutputTokens,
    ) {}

    public static function fromConfig(): self
    {
        $c = config('services.gemini');

        return new self(
            $c['key'] ?? null,
            $c['model'],
            rtrim($c['base_url'], '/'),
            (int) $c['timeout'],
            (int) $c['max_output_tokens'],
        );
    }

    public function provider(): string
    {
        return 'google_gemini';
    }

    public function model(): string
    {
        return $this->modelName;
    }

    public function generate(?string $systemInstruction, string $prompt, float $temperature, ?array $jsonSchema = null): LlmResponse
    {
        if (blank($this->apiKey)) {
            throw new LlmException('No hay una clave de API de Gemini configurada (GEMINI_API_KEY en el archivo .env).');
        }

        $generationConfig = [
            'temperature' => $temperature,
            'maxOutputTokens' => $this->maxOutputTokens,
        ];
        if ($jsonSchema !== null) {
            $generationConfig['responseMimeType'] = 'application/json';
            $generationConfig['responseJsonSchema'] = $jsonSchema;
        }

        $body = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => $generationConfig,
        ];
        if ($systemInstruction !== null && $systemInstruction !== '') {
            $body['systemInstruction'] = ['parts' => [['text' => $systemInstruction]]];
        }

        $start = hrtime(true);
        try {
            $response = Http::withHeaders(['x-goog-api-key' => $this->apiKey])
                ->acceptJson()
                ->timeout($this->timeoutSeconds)
                ->post("{$this->baseUrl}/models/{$this->modelName}:generateContent", $body);
        } catch (ConnectionException) {
            throw new LlmException('No se pudo conectar con la API de Gemini (tiempo de espera agotado o sin red).', $this->elapsed($start));
        } catch (RequestException $e) {
            // Rechazo antes de llegar a Gemini (por ejemplo, un proxy o firewall de la red).
            throw new LlmException('La conexión con la API de Gemini fue rechazada por la red (HTTP '.$e->response->status().').', $this->elapsed($start));
        }
        $elapsed = $this->elapsed($start);

        if ($response->failed()) {
            $apiMessage = (string) data_get($response->json(), 'error.message', '');
            $message = match (true) {
                $response->status() === 429 => 'Se alcanzó el límite de solicitudes de la API de Gemini. Intenta nuevamente en unos minutos.',
                in_array($response->status(), [401, 403], true) => 'La API de Gemini rechazó la clave configurada.',
                $response->status() === 404 => "El modelo «{$this->modelName}» no está disponible en la API de Gemini.",
                default => 'La API de Gemini respondió con error '.$response->status().'.',
            };
            if ($apiMessage !== '' && ! in_array($response->status(), [401, 403], true)) {
                $message .= ' Detalle: '.mb_substr($apiMessage, 0, 200);
            }
            throw new LlmException($message, $elapsed);
        }

        $data = $response->json();
        $parts = data_get($data, 'candidates.0.content.parts', []);
        $text = trim(implode('', array_map(
            fn ($p) => ($p['thought'] ?? false) ? '' : (string) ($p['text'] ?? ''),
            is_array($parts) ? $parts : [],
        )));
        $finish = data_get($data, 'candidates.0.finishReason');

        if ($text === '') {
            $reason = data_get($data, 'promptFeedback.blockReason') ?? $finish ?? 'sin texto';
            throw new LlmException("La API de Gemini no devolvió texto (motivo: {$reason}).", $elapsed);
        }

        return new LlmResponse(
            text: $text,
            model: (string) (data_get($data, 'modelVersion') ?: $this->modelName),
            responseTimeMs: $elapsed,
            promptTokens: data_get($data, 'usageMetadata.promptTokenCount'),
            completionTokens: data_get($data, 'usageMetadata.candidatesTokenCount'),
            finishReason: $finish,
        );
    }

    private function elapsed(int $start): int
    {
        return (int) round((hrtime(true) - $start) / 1_000_000);
    }
}
