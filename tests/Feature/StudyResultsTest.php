<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ContentEvaluation;
use App\Models\ContentRequest;
use App\Models\ContentVersion;
use App\Models\User;
use App\Services\StudyResults;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class StudyResultsTest extends TestCase
{
    public function test_el_seeder_carga_las_llamadas_reales_una_sola_vez(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(36, ContentRequest::study()->where('status', 'completed')->count());
        $this->assertSame(4, ContentRequest::study()->where('status', 'failed')->count());
        $this->assertSame(36, ContentVersion::count());
        $this->assertSame(0, ContentRequest::whereNull('catalog_item_id')->orWhereNull('target_audience_id')->orWhereNull('communication_channel_id')->count());
        $this->assertSame('2026-12-25', ContentRequest::first()->created_at->toDateString());
        $this->artisan('contentai:experimento', ['--pausa' => 0])->assertExitCode(0); // no llama a la API
    }

    public function test_los_resultados_excluyen_lo_que_no_es_del_estudio(): void
    {
        $this->seed(DatabaseSeeder::class);
        $before = app(StudyResults::class)->summary();
        $this->assertSame(12, $before['cases']);
        $this->assertSame(12, $before['rows']['contextualized_pyme']['completed']);

        // Uso normal, un experimento propio y una salida del estudio con el prompt anterior.
        $study = ContentRequest::study()->where('status', 'completed')->first();
        foreach ([[null, 'prompts-v2'], ['MI-CASO', 'prompts-v2'], ['CASO-01', 'prompts-v1']] as [$code, $prompt]) {
            $copy = $study->replicate();
            $copy->fill(['experiment_case_code' => $code, 'compiled_context_json' => ['prompt_version' => $prompt], 'response_time_ms' => 99999])->save();
            $version = $copy->versions()->create(['version_number' => 1, 'origin' => 'ai_generated', 'content_body' => 'x']);
            ContentEvaluation::create(['content_version_id' => $version->id, 'evaluator_user_id' => User::first()->id, 'brand_alignment_score' => 1,
                'audience_relevance_score' => 1, 'commercial_clarity_score' => 1, 'cta_effectiveness_score' => 1, 'overall_score' => 1]);
        }
        $this->assertEquals($before, app(StudyResults::class)->summary());

        $tecno = Company::where('business_name', 'TecnoBarrio')->first();
        $this->assertSame(6, app(StudyResults::class)->summary($tecno->id)['cases']);
        $this->actingAs($tecno->owner)->get(route('research.results'))->assertOk()->assertSee('6 de 12');
    }

    public function test_los_codigos_del_estudio_estan_reservados(): void
    {
        [$manager, , $audience, $item] = $this->managerWithCompany();
        $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item, ['experiment_case_code' => 'caso-01']))
            ->assertSessionHasErrors('experiment_case_code');
    }

    public function test_carga_las_notas_solo_sobre_el_texto_evaluado_y_una_sola_vez(): void
    {
        // Notas ficticias, solo para esta prueba.
        $file = tempnam(sys_get_temp_dir(), 'notas');
        file_put_contents($file, "experiment_case_code,prompt_strategy,evaluador,brand_alignment_score,audience_relevance_score,commercial_clarity_score,cta_effectiveness_score,requires_manual_correction,perceived_utility\n"
            ."CASO-01,baseline_generic,1,2,3,4,5,1,useful\nCASO-02,baseline_generic,1,1,1,1,1,0,not_useful\n");
        config(['app.study_evaluations_file' => '']);
        $this->seed(DatabaseSeeder::class);
        // El CASO-02 se generó otra vez: su nota ya no corresponde al texto.
        ContentVersion::whereHas('contentRequest', fn ($q) => $q->where('experiment_case_code', 'CASO-02'))->update(['content_body' => 'otro texto']);

        config(['app.study_evaluations_file' => $file]);
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        unlink($file);

        $row = app(StudyResults::class)->summary()['rows']['baseline_generic'];
        $this->assertSame(1, $row['evaluations']);
        $this->assertSame(3.5, $row['overall']);
        $this->assertFalse(User::where('email', 'evaluador1@estudio.local')->first()->is_active);
    }
}
