<?php

namespace Database\Seeders;

use App\Models\CommunicationChannel;
use App\Models\Company;
use App\Models\ContentRequest;
use App\Models\ContentType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Carga las llamadas reales a Gemini del estudio (database/experimento/generaciones.json) para que el panel
 * de resultados se pueda reproducir sin volver a gastar cuota. No genera ni modifica textos.
 * Se puede repetir: omite cada caso y estrategia que ya tenga una salida completada con la misma versión del prompt.
 */
class StudySeeder extends Seeder
{
    public function run(): void
    {
        $read = fn (string $file) => json_decode(file_get_contents(database_path("experimento/{$file}")), true);
        $cases = collect($read('casos.json')['casos'])->keyBy('codigo');
        $groups = collect($read('generaciones.json')['generaciones'])
            ->groupBy(fn ($g) => $g['experiment_case_code'].'|'.$g['prompt_strategy']);

        foreach ($groups as $calls) {
            $first = $calls[0];
            $exists = ContentRequest::where('experiment_case_code', $first['experiment_case_code'])
                ->where('prompt_strategy', $first['prompt_strategy'])->where('status', 'completed')
                ->where('compiled_context_json->prompt_version', $first['compiled_context_json']['prompt_version'])->exists();
            $case = $cases[$first['experiment_case_code']];
            $company = Company::where('business_name', $case['empresa'])->first();
            if ($exists || ! $company) {
                continue;
            }

            $links = [
                'company_id' => $company->id,
                'user_id' => $company->user_id,
                'content_type_id' => ContentType::where('slug', $case['tipo'])->value('id'),
                'catalog_item_id' => $company->catalogItems()->where('name', $case['producto'])->value('id'),
                'target_audience_id' => $company->targetAudiences()->where('segment_name', $case['publico'])->value('id'),
                'communication_channel_id' => CommunicationChannel::where('code', $case['canal'])->value('id'),
            ];
            DB::transaction(fn () => $calls->each(fn (array $call) => $this->import($call, $links)));
        }
    }

    private function import(array $call, array $links): void
    {
        $output = $call['output'];
        unset($call['output']);
        // Se conservan las fechas reales de cada llamada.
        $dates = array_map(
            fn (string $date) => Carbon::parse($date)->setTimezone(config('app.timezone')),
            ['created_at' => $call['created_at'], 'updated_at' => $call['updated_at']],
        );

        $request = new ContentRequest;
        $request->timestamps = false;
        $request->forceFill([...$call, ...$links, ...$dates])->save();

        if ($output !== null) {
            $version = $request->versions()->make([
                ...$output,
                'version_number' => 1, 'origin' => 'ai_generated', 'review_status' => 'generated', 'edit_distance_ratio' => 0,
            ]);
            $version->timestamps = false;
            $version->forceFill(['created_at' => $dates['updated_at'], 'updated_at' => $dates['updated_at']])->save();
        }
    }
}
