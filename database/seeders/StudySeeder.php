<?php

namespace Database\Seeders;

use App\Models\CommunicationChannel;
use App\Models\Company;
use App\Models\ContentEvaluation;
use App\Models\ContentRequest;
use App\Models\ContentType;
use App\Models\ContentVersion;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga las llamadas reales a Gemini del estudio (database/experimento/generaciones.json) para que el panel
 * de resultados se pueda reproducir sin volver a gastar cuota. No genera ni modifica textos.
 * Se puede repetir: omite cada caso y estrategia que ya tenga una salida completada con la misma versión del prompt.
 *
 * Si existe database/experimento/evaluaciones.csv, carga además las notas de los evaluadores (sin nombres ni comentarios).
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

        $file = config('app.study_evaluations_file');
        if (is_file($file)) {
            $this->importEvaluations($file, $groups);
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

    /** Cada nota se asocia solo al texto exacto que se evaluó: si el caso se generó de nuevo, se omite. */
    private function importEvaluations(string $file, Collection $groups): void
    {
        $rows = array_map('str_getcsv', file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        $header = array_shift($rows);

        DB::transaction(function () use ($rows, $header, $groups) {
            foreach ($rows as $row) {
                $data = array_combine($header, $row);
                $call = $groups[$data['experiment_case_code'].'|'.$data['prompt_strategy']]->firstWhere('status', 'completed');
                $version = ContentVersion::where('version_number', 1)->where('content_body', $call['output']['content_body'])
                    ->whereHas('contentRequest', fn ($q) => $q->study()->where('experiment_case_code', $data['experiment_case_code'])
                        ->where('prompt_strategy', $data['prompt_strategy']))->first();
                if (! $version) {
                    continue;
                }

                $scores = Arr::only($data, ['brand_alignment_score', 'audience_relevance_score', 'commercial_clarity_score', 'cta_effectiveness_score']);
                ContentEvaluation::firstOrCreate(
                    ['content_version_id' => $version->id, 'evaluator_user_id' => $this->evaluator((int) $data['evaluador'])->id],
                    [...$scores, 'overall_score' => round(array_sum($scores) / 4, 2),
                        'requires_manual_correction' => (bool) $data['requires_manual_correction'], 'perceived_utility' => $data['perceived_utility']],
                );
            }
        });
    }

    /** Los evaluadores respondieron en Excel: su cuenta solo identifica sus notas y no permite iniciar sesión. */
    private function evaluator(int $number): User
    {
        return User::firstOrCreate(['email' => "evaluador{$number}@estudio.local"], [
            'name' => "Evaluador {$number} del estudio",
            'role_id' => Role::where('slug', User::EVALUATOR)->value('id'),
            'password' => Str::random(40),
            'is_active' => false,
        ]);
    }
}
