<?php

namespace App\Services;

use App\Models\ContentRequest;
use App\Models\ContentVersion;
use App\Models\User;
use App\Services\Ai\GenerationInput;
use App\Services\Ai\LanguageModelClient;
use App\Services\Ai\LlmException;
use App\Services\Ai\PromptBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Flujo de generación: construir prompt → registrar solicitud (pending) → llamar al modelo →
 * guardar la versión 1 y cerrar la solicitud (completed) o registrar el fallo (failed).
 */
class ContentGenerationService
{
    public function __construct(
        private readonly LanguageModelClient $client,
        private readonly PromptBuilder $prompts,
        private readonly AuditLogger $audit,
    ) {}

    public function generate(User $user, GenerationInput $in, string $strategy, ?string $caseCode = null): ContentRequest
    {
        $built = $this->prompts->build($strategy, $in);
        $temperature = (float) config('services.gemini.temperature');

        $request = ContentRequest::create([
            'company_id' => $in->company->id,
            'user_id' => $user->id,
            'content_type_id' => $in->contentType->id,
            'catalog_item_id' => $in->catalogItem->id,
            'campaign_id' => $in->campaign?->id,
            'target_audience_id' => $in->audience?->id,
            'communication_channel_id' => $in->channel?->id,
            'experiment_case_code' => $caseCode,
            'prompt_strategy' => $strategy,
            'user_instruction' => $in->instruction,
            'compiled_context_json' => $built->context,
            'final_prompt_sent' => $built->asStoredText(),
            'llm_provider' => $this->client->provider(),
            'llm_model' => $this->client->model(),
            'temperature' => $temperature,
            'status' => 'pending',
        ]);

        try {
            $response = $this->client->generate($built->systemInstruction, $built->prompt, $temperature, PromptBuilder::responseSchema());
        } catch (LlmException $e) {
            $request->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
                'response_time_ms' => $e->responseTimeMs,
            ]);
            $this->audit->record('GENERATE_AI_CONTENT_FAILED', $request, details: ['strategy' => $strategy, 'error' => $e->getMessage()]);

            return $request;
        }

        $parsed = self::parseOutput($response->text);

        DB::transaction(function () use ($request, $response, $parsed) {
            $request->update([
                'status' => 'completed',
                'llm_model' => $response->model,
                'response_time_ms' => $response->responseTimeMs,
                'prompt_tokens' => $response->promptTokens,
                'completion_tokens' => $response->completionTokens,
            ]);
            ContentVersion::create([
                'content_request_id' => $request->id,
                'version_number' => 1,
                'origin' => 'ai_generated',
                'generated_title' => $parsed['title'],
                'content_body' => $parsed['body'],
                'call_to_action' => $parsed['cta'],
                'hashtags_or_keywords' => $parsed['hashtags'],
                'review_status' => 'generated',
                'edit_distance_ratio' => 0,
            ]);
        });

        $this->audit->record('GENERATE_AI_CONTENT', $request, details: [
            'strategy' => $strategy,
            'model' => $response->model,
            'response_time_ms' => $response->responseTimeMs,
        ]);

        return $request->refresh();
    }

    /**
     * Convierte la respuesta JSON del modelo en campos de content_versions.
     * Si el modelo no devolvió JSON válido, se guarda el texto completo como cuerpo.
     *
     * @return array{title: ?string, body: string, cta: ?string, hashtags: ?string}
     */
    public static function parseOutput(string $text): array
    {
        $clean = trim(preg_replace('/^```(?:json)?\s*|\s*```$/u', '', trim($text)));
        $data = json_decode($clean, true);

        if (! is_array($data) || ! isset($data['cuerpo']) || ! is_string($data['cuerpo'])) {
            return ['title' => null, 'body' => $text, 'cta' => null, 'hashtags' => null];
        }

        $cut = fn ($v) => is_string($v) && trim($v) !== '' ? mb_substr(trim($v), 0, 255) : null;

        return [
            'title' => $cut($data['titulo'] ?? null),
            'body' => trim($data['cuerpo']),
            'cta' => $cut($data['llamado_accion'] ?? null),
            'hashtags' => $cut($data['hashtags'] ?? null),
        ];
    }
}
