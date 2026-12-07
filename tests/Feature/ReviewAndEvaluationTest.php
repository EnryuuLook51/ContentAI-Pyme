<?php

namespace Tests\Feature;

use App\Models\ContentRequest;
use App\Models\User;
use Tests\TestCase;

class ReviewAndEvaluationTest extends TestCase
{
    private function generated(): array
    {
        [$manager, $company, $audience, $item] = $this->managerWithCompany();
        $this->fakeGemini();
        $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item));

        return [$manager, $company, ContentRequest::firstOrFail()];
    }

    public function test_editar_crea_nueva_version_y_conserva_la_original(): void
    {
        [$manager, , $req] = $this->generated();

        $this->actingAs($manager)->post(route('contents.versions.store', $req), [
            'generated_title' => '¿Tu computadora se calienta?',
            'content_body' => 'En TecnoBarrio limpiamos y revisamos tu equipo.',
            'call_to_action' => 'Escríbenos por WhatsApp',
        ])->assertRedirect(route('contents.show', $req));

        $versions = $req->versions()->get();
        $this->assertCount(2, $versions);
        $this->assertSame('En TecnoBarrio limpiamos tu equipo.', $versions[0]->content_body);
        $this->assertSame('user_edited', $versions[1]->origin);
        $this->assertSame('modified', $versions[1]->review_status);
        $this->assertGreaterThan(0, (float) $versions[1]->edit_distance_ratio);
        $this->assertLessThan(1, (float) $versions[1]->edit_distance_ratio);
    }

    public function test_aprobar_y_descartar_solo_gestor(): void
    {
        [$manager, $company, $req] = $this->generated();
        $version = $req->versions()->first();
        $creator = $this->makeUser(User::CREATOR, ['company_id' => $company->id]);

        $this->actingAs($creator)->post(route('versions.approve', $version))->assertForbidden();
        $this->actingAs($manager)->post(route('versions.approve', $version), ['review_notes' => 'Listo'])->assertRedirect();

        $version->refresh();
        $this->assertSame('approved', $version->review_status);
        $this->assertSame($manager->id, $version->reviewed_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'APPROVE_VERSION']);

        $this->actingAs($manager)->post(route('versions.discard', $version))->assertRedirect();
        $this->assertSame('discarded', $version->fresh()->review_status);
    }

    public function test_evaluacion_ciega_calcula_el_puntaje_global(): void
    {
        [, , $req] = $this->generated();
        $version = $req->versions()->first();
        $evaluator = $this->makeUser(User::EVALUATOR);

        $this->actingAs($evaluator)->get(route('evaluations.create', $version))
            ->assertOk()->assertDontSee('Contextualizada con perfil PYME');

        $this->actingAs($evaluator)->post(route('evaluations.store', $version), [
            'brand_alignment_score' => 5, 'audience_relevance_score' => 4, 'commercial_clarity_score' => 4,
            'cta_effectiveness_score' => 3, 'perceived_utility' => 'useful', 'requires_manual_correction' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('content_evaluations', ['content_version_id' => $version->id, 'overall_score' => 4.00, 'requires_manual_correction' => 1]);
    }

    public function test_evaluacion_rechaza_puntajes_fuera_de_escala(): void
    {
        [, , $req] = $this->generated();
        $evaluator = $this->makeUser(User::EVALUATOR);

        $this->actingAs($evaluator)->post(route('evaluations.store', $req->versions()->first()), [
            'brand_alignment_score' => 7, 'audience_relevance_score' => 0, 'commercial_clarity_score' => 3,
            'cta_effectiveness_score' => 3, 'perceived_utility' => 'useful',
        ])->assertSessionHasErrors(['brand_alignment_score', 'audience_relevance_score']);
        $this->assertDatabaseCount('content_evaluations', 0);
    }

    public function test_panel_de_resultados_por_estrategia(): void
    {
        [$manager] = $this->generated();
        $this->actingAs($manager)->get(route('research.results'))->assertOk()
            ->assertSee('Resultados preliminares')->assertSee('Contextualizada con perfil PYME');
    }
}
