<?php

use App\Services\Ai\LanguageModelClient;
use App\Services\Ai\LlmException;
use Illuminate\Support\Facades\Artisan;

/*
 * Prueba de conexión con la API de IA configurada en .env (no guarda nada en la base de datos).
 * Uso: php artisan contentai:probar-ia
 */
Artisan::command('contentai:probar-ia {texto=Escribe una frase de bienvenida para una bodega de barrio.}', function (LanguageModelClient $client, string $texto) {
    $this->info("Proveedor: {$client->provider()} · Modelo: {$client->model()}");
    try {
        $r = $client->generate('Responde en español en una sola oración.', $texto, (float) config('services.gemini.temperature'));
    } catch (LlmException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->line("Modelo que respondió: {$r->model}");
    $this->line("Tiempo: {$r->responseTimeMs} ms · Tokens: {$r->promptTokens} entrada / {$r->completionTokens} salida");
    $this->newLine();
    $this->line($r->text);

    return 0;
})->purpose('Comprueba la conexión real con la API de Gemini');

/*
 * Ejecuta los casos del estudio (database/experimento/casos.json) con las tres estrategias,
 * usando la API real configurada en .env. Cada llamada queda registrada en content_requests.
 * Uso: php artisan contentai:experimento            (todos los casos)
 *      php artisan contentai:experimento CASO-01    (un caso)
 */
Artisan::command('contentai:experimento {caso? : Código de un caso concreto} {--archivo=database/experimento/casos.json} {--pausa=4 : Segundos entre llamadas}', function (\App\Services\ContentGenerationService $service) {
    $data = json_decode(file_get_contents(base_path($this->option('archivo'))), true);
    $casos = collect($data['casos'] ?? [])->when($this->argument('caso'), fn ($c) => $c->where('codigo', $this->argument('caso')));
    if ($casos->isEmpty()) {
        $this->error('No se encontraron casos.');

        return 1;
    }
    $strategies = array_keys(\App\Models\ContentRequest::STRATEGIES);
    $rows = [];
    foreach ($casos as $caso) {
        $company = \App\Models\Company::with('brandIdentity', 'owner')->where('business_name', $caso['empresa'])->first();
        $item = $company?->catalogItems()->where('name', $caso['producto'])->first();
        $audience = $company?->targetAudiences()->where('segment_name', $caso['publico'])->first();
        $type = \App\Models\ContentType::where('slug', $caso['tipo'])->first();
        $channel = isset($caso['canal']) ? \App\Models\CommunicationChannel::where('code', $caso['canal'])->first() : null;
        if (! $company || ! $item || ! $audience || ! $type) {
            $this->error("{$caso['codigo']}: faltan datos (empresa, producto, público o tipo). ¿Ejecutaste php artisan db:seed?");

            continue;
        }
        // Solo cuentan las salidas de la versión actual del prompt: si el prompt cambia, el caso se vuelve a generar.
        $completed = fn () => \App\Models\ContentRequest::where('experiment_case_code', $caso['codigo'])->where('status', 'completed')
            ->where('compiled_context_json->prompt_version', \App\Services\Ai\PromptBuilder::VERSION);
        if ($completed()->distinct()->count('prompt_strategy') >= count($strategies)) {
            $this->line("{$caso['codigo']}: ya generado, se omite.");

            continue;
        }
        $input = new \App\Services\Ai\GenerationInput($company, $type, $item, $audience, $channel, null, $caso['instruccion']);
        foreach ($strategies as $s) {
            $done = $completed()->where('prompt_strategy', $s)->exists();
            if ($done) {
                continue;
            }
            $r = $service->generate($company->owner, $input, $s, $caso['codigo']);
            $rows[] = [$caso['codigo'], $s, $r->status, $r->llm_model, $r->response_time_ms, $r->prompt_tokens, $r->completion_tokens, $r->error_message];
            $this->line(sprintf('%s · %-20s · %s · %s ms', $caso['codigo'], $s, $r->status, $r->response_time_ms ?? '—'));
            sleep((int) $this->option('pausa'));
        }
    }
    if ($rows) {
        $this->table(['Caso', 'Estrategia', 'Estado', 'Modelo', 'ms', 'Tokens in', 'Tokens out', 'Error'], $rows);
    }

    return 0;
})->purpose('Genera los casos del estudio con las tres estrategias (API real)');

/*
 * Exporta las generaciones del estudio y sus evaluaciones a CSV (storage/app/experimento/).
 * Por defecto exporta solo la versión actual del prompt, para no mezclar salidas de versiones distintas.
 * Uso: php artisan contentai:exportar
 *      php artisan contentai:exportar --todas    (incluye versiones anteriores del prompt)
 */
Artisan::command('contentai:exportar {--todas : Incluye las salidas de versiones anteriores del prompt}', function () {
    $dir = storage_path('app/experimento');
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $reqs = \App\Models\ContentRequest::with(['company', 'contentType', 'catalogItem', 'communicationChannel', 'versions.evaluations'])
        ->whereNotNull('experiment_case_code')
        ->when(! $this->option('todas'), fn ($q) => $q->where('compiled_context_json->prompt_version', \App\Services\Ai\PromptBuilder::VERSION))
        ->orderBy('experiment_case_code')->orderBy('prompt_strategy')->get();

    $f = fopen("$dir/generaciones.csv", 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ['id', 'caso', 'empresa', 'sintetica', 'tipo', 'canal', 'producto', 'estrategia', 'estado', 'modelo', 'temperatura', 'tiempo_ms', 'tokens_entrada', 'tokens_salida', 'fecha', 'titulo', 'cuerpo', 'llamado_accion', 'hashtags', 'error', 'version_prompt']);
    foreach ($reqs as $r) {
        $v = $r->versions->firstWhere('version_number', 1);
        fputcsv($f, [$r->id, $r->experiment_case_code, $r->company->business_name, $r->company->is_synthetic ? 1 : 0, $r->contentType->name, $r->communicationChannel?->name,
            $r->catalogItem?->name, $r->prompt_strategy, $r->status, $r->llm_model, $r->temperature, $r->response_time_ms, $r->prompt_tokens, $r->completion_tokens,
            $r->created_at->format('Y-m-d H:i:s'), $v?->generated_title, $v?->content_body, $v?->call_to_action, $v?->hashtags_or_keywords, $r->error_message, $r->compiled_context_json['prompt_version'] ?? null]);
    }
    fclose($f);

    $f = fopen("$dir/evaluaciones.csv", 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ['request_id', 'caso', 'estrategia', 'evaluador_id', 'marca', 'publico', 'claridad', 'cta', 'global', 'requiere_correccion', 'utilidad', 'comentario']);
    $n = 0;
    foreach ($reqs as $r) {
        foreach ($r->versions->firstWhere('version_number', 1)?->evaluations ?? [] as $e) {
            fputcsv($f, [$r->id, $r->experiment_case_code, $r->prompt_strategy, $e->evaluator_user_id, $e->brand_alignment_score, $e->audience_relevance_score,
                $e->commercial_clarity_score, $e->cta_effectiveness_score, $e->overall_score, $e->requires_manual_correction ? 1 : 0, $e->perceived_utility, $e->qualitative_feedback]);
            $n++;
        }
    }
    fclose($f);

    $this->info("Exportadas {$reqs->count()} generaciones y {$n} evaluaciones en {$dir}");

    return 0;
})->purpose('Exporta generaciones y evaluaciones del estudio a CSV');
