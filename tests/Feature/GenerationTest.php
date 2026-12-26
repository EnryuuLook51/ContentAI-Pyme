<?php

namespace Tests\Feature;

use App\Models\ContentRequest;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GenerationTest extends TestCase
{
    public function test_generacion_contextualizada_llama_a_gemini_y_registra_todo(): void
    {
        [$manager, $company, $audience, $item] = $this->managerWithCompany();
        $this->fakeGemini();

        $response = $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item));

        $req = ContentRequest::firstOrFail();
        $response->assertRedirect(route('contents.show', $req));

        // Registro de la interacción
        $this->assertSame('completed', $req->status);
        $this->assertSame('contextualized_pyme', $req->prompt_strategy);
        $this->assertSame('google_gemini', $req->llm_provider);
        $this->assertSame('gemini-test-model-001', $req->llm_model);
        $this->assertSame(321, $req->prompt_tokens);
        $this->assertSame(87, $req->completion_tokens);
        $this->assertNotNull($req->response_time_ms);
        $this->assertSame('TecnoBarrio', $req->compiled_context_json['company']['Nombre']);
        $this->assertStringContainsString('No prometer que nunca fallará', $req->final_prompt_sent);

        // La clave de API nunca se guarda
        $this->assertStringNotContainsString('clave-de-prueba-NO-REAL', $req->final_prompt_sent);
        $this->assertStringNotContainsString('clave-de-prueba-NO-REAL', json_encode($req->compiled_context_json));

        // Versión 1 con la salida de la IA
        $v = $req->versions()->firstOrFail();
        $this->assertSame(1, $v->version_number);
        $this->assertSame('ai_generated', $v->origin);
        $this->assertSame('¿Tu computadora se calienta?', $v->generated_title);
        $this->assertSame('Escríbenos por WhatsApp', $v->call_to_action);

        // Petición HTTP real enviada al endpoint de Gemini
        Http::assertSent(function (Request $r) {
            return str_contains($r->url(), '/models/gemini-test-model:generateContent')
                && $r->hasHeader('x-goog-api-key', 'clave-de-prueba-NO-REAL')
                && $r['generationConfig']['responseMimeType'] === 'application/json'
                && str_contains($r['contents'][0]['parts'][0]['text'], 'TecnoBarrio');
        });

        $this->actingAs($manager)->get(route('contents.show', $req))->assertOk()->assertSee('En TecnoBarrio limpiamos tu equipo.');
    }

    public function test_la_linea_base_no_envia_datos_de_la_empresa(): void
    {
        [$manager, , $audience, $item] = $this->managerWithCompany();
        $this->fakeGemini();

        $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item, ['prompt_strategy' => 'baseline_generic']));

        $req = ContentRequest::firstOrFail();
        $this->assertStringNotContainsString('TecnoBarrio', $req->final_prompt_sent);
        $this->assertStringNotContainsString('Cercano y profesional', $req->final_prompt_sent);
        $this->assertArrayNotHasKey('company', $req->compiled_context_json);
    }

    public function test_modo_experimento_genera_las_tres_estrategias_con_el_mismo_caso(): void
    {
        [$manager, , $audience, $item] = $this->managerWithCompany();
        $this->fakeGemini();

        $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item, ['experiment' => '1', 'experiment_case_code' => 'prueba-01']))
            ->assertRedirect(route('contents.index', ['caso' => 'PRUEBA-01']));

        $this->assertSame(3, ContentRequest::where('experiment_case_code', 'PRUEBA-01')->count());
        $this->assertEqualsCanonicalizing(
            ['baseline_generic', 'structured_template', 'contextualized_pyme'],
            ContentRequest::pluck('prompt_strategy')->all(),
        );
        Http::assertSentCount(3);
    }

    public function test_fallo_de_la_api_queda_registrado_sin_texto_inventado(): void
    {
        [$manager, , $audience, $item] = $this->managerWithCompany();
        $this->fakeGemini(status: 429);

        $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item))->assertSessionHas('error');

        $req = ContentRequest::firstOrFail();
        $this->assertSame('failed', $req->status);
        $this->assertStringContainsString('límite de solicitudes', $req->error_message);
        $this->assertSame(0, $req->versions()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'GENERATE_AI_CONTENT_FAILED']);
    }

    public function test_sin_clave_configurada_se_registra_el_fallo(): void
    {
        [$manager, , $audience, $item] = $this->managerWithCompany();
        config(['services.gemini.key' => null]);

        $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item));

        $this->assertSame('failed', ContentRequest::firstOrFail()->status);
        Http::assertNothingSent();
    }

    public function test_validacion_de_la_solicitud_de_generacion(): void
    {
        [$manager] = $this->managerWithCompany();
        $this->actingAs($manager)->post(route('generate.store'), ['user_instruction' => 'corto', 'prompt_strategy' => 'otra'])
            ->assertSessionHasErrors(['catalog_item_id', 'target_audience_id', 'content_type_id', 'user_instruction', 'prompt_strategy']);
        $this->assertDatabaseCount('content_requests', 0);
    }

    public function test_respuesta_que_no_es_json_se_guarda_como_cuerpo(): void
    {
        [$manager, , $audience, $item] = $this->managerWithCompany();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Texto libre sin JSON']]], 'finishReason' => 'STOP']],
        ])]);

        $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item));

        $this->assertSame('Texto libre sin JSON', ContentRequest::firstOrFail()->versions()->first()->content_body);
    }

    public function test_limite_de_generaciones_por_minuto(): void
    {
        config(['services.gemini.requests_per_minute' => 2]);
        [$manager, , $audience, $item] = $this->managerWithCompany();
        $this->fakeGemini();

        $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item))->assertRedirect();
        $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item))->assertRedirect();
        $this->actingAs($manager)->post(route('generate.store'), $this->generationPayload($audience, $item))->assertStatus(429);
    }
}
