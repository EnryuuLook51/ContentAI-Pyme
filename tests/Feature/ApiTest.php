<?php

namespace Tests\Feature;

use App\Models\CatalogItem;
use App\Models\ContentRequest;
use App\Models\User;
use Tests\TestCase;

class ApiTest extends TestCase
{
    private function token(User $user): string
    {
        return $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'Secreta123'])->assertOk()->json('token');
    }

    /** Cada petición parte de cero, como en un cliente real: sin usuario recordado de la petición anterior. */
    private function api(string $method, string $uri, array $data = [], ?string $token = null)
    {
        $this->app['auth']->forgetGuards();

        return $this->json($method, "/api/v1{$uri}", $data, $token ? ['Authorization' => "Bearer {$token}"] : []);
    }

    private function itemPayload(array $extra = []): array
    {
        return ['item_type' => 'service', 'name' => 'Instalación de redes', 'category' => 'Redes', 'description' => 'Cableado',
            'features' => 'Cable UTP', 'benefits' => 'Internet estable', ...$extra];
    }

    public function test_login_entrega_un_token_y_logout_lo_anula(): void
    {
        [$manager] = $this->managerWithCompany();
        $token = $this->token($manager);

        $this->assertDatabaseMissing('personal_access_tokens', ['token' => $token]);
        $this->api('GET', '/yo', token: $token)->assertOk()
            ->assertJsonPath('data.role', 'pyme_manager')->assertJsonPath('data.company.business_name', 'TecnoBarrio');
        $this->api('POST', '/logout', token: $token)->assertNoContent();
        $this->api('GET', '/yo', token: $token)->assertUnauthorized();
    }

    public function test_rechaza_credenciales_malas_cuentas_inactivas_y_peticiones_sin_token(): void
    {
        $user = $this->makeUser(User::MANAGER);
        $this->api('POST', '/login', ['email' => $user->email, 'password' => 'otra'])->assertUnauthorized();
        $user->update(['is_active' => false]);
        $this->api('POST', '/login', ['email' => $user->email, 'password' => 'Secreta123'])->assertUnauthorized();
        $this->api('GET', '/catalogo')->assertUnauthorized()->assertJsonStructure(['message']);
        // Sin la cabecera Accept también responde JSON y no redirige al formulario web.
        $this->get('/api/v1/catalogo')->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
    }

    public function test_la_sesion_web_no_sirve_como_acceso_a_la_api(): void
    {
        [$manager] = $this->managerWithCompany();
        $this->actingAs($manager, 'web')->getJson('/api/v1/catalogo')->assertUnauthorized();
    }

    public function test_limita_los_intentos_de_login(): void
    {
        foreach (range(1, 5) as $i) {
            $this->api('POST', '/login', ['email' => 'x@test.local', 'password' => 'mal'])->assertUnauthorized();
        }
        $this->api('POST', '/login', ['email' => 'x@test.local', 'password' => 'mal'])->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_desactivar_la_cuenta_o_cambiar_la_clave_corta_el_acceso(): void
    {
        [$manager] = $this->managerWithCompany();
        $token = $this->token($manager);
        $manager->update(['is_active' => false]);
        $this->api('GET', '/yo', token: $token)->assertForbidden();

        $manager->update(['is_active' => true, 'password' => 'Nueva12345']);
        $this->api('GET', '/yo', token: $token)->assertUnauthorized();
    }

    public function test_crud_del_catalogo(): void
    {
        [$manager, $company] = $this->managerWithCompany();
        $token = $this->token($manager);

        $id = $this->api('POST', '/catalogo', $this->itemPayload(), $token)->assertCreated()->assertHeader('Location')
            ->assertJsonPath('data.is_active', true)->json('data.id');
        $this->assertSame($company->id, CatalogItem::find($id)->company_id);
        $this->api('GET', '/catalogo', token: $token)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2);
        $this->api('PUT', "/catalogo/{$id}", $this->itemPayload(['name' => 'Redes', 'is_active' => false]), $token)->assertOk()->assertJsonPath('data.name', 'Redes');
        // Omitir is_active no reactiva el registro.
        $this->api('PUT', "/catalogo/{$id}", $this->itemPayload(), $token)->assertOk()->assertJsonPath('data.is_active', false);
        $this->api('POST', '/catalogo', ['name' => ''], $token)->assertUnprocessable()->assertJsonValidationErrors(['name', 'item_type']);
        $this->api('DELETE', "/catalogo/{$id}", token: $token)->assertNoContent();
        $this->api('GET', "/catalogo/{$id}", token: $token)->assertNotFound()->assertExactJson(['message' => 'Recurso no encontrado.']);
    }

    public function test_aislamiento_entre_empresas_y_roles(): void
    {
        [$manager] = $this->managerWithCompany();
        [$other, , , $foreignItem] = $this->managerWithCompany('Otra');
        $this->fakeGemini();
        $token = $this->token($manager);

        foreach (['GET', 'DELETE'] as $method) {
            $this->api($method, "/catalogo/{$foreignItem->id}", token: $token)->assertNotFound();
        }
        $this->api('PUT', "/catalogo/{$foreignItem->id}", $this->itemPayload(), $token)->assertNotFound();

        $evaluator = $this->token($this->makeUser(User::EVALUATOR));
        $this->api('GET', '/catalogo', token: $evaluator)->assertForbidden();
        $this->api('GET', '/resultados', token: $evaluator)->assertOk();
        $orphan = $this->token($this->makeUser(User::MANAGER));
        $this->api('GET', '/catalogo', token: $orphan)->assertForbidden();
    }

    public function test_genera_contenido_y_lo_consulta(): void
    {
        [$manager, , $audience, $item] = $this->managerWithCompany();
        $this->fakeGemini();
        $token = $this->token($manager);

        $this->api('GET', '/opciones', token: $token)->assertOk()->assertJsonPath('data.catalog_items.0.id', $item->id);
        $id = $this->api('POST', '/contenidos', $this->generationPayload($audience, $item), $token)->assertCreated()
            ->assertJsonPath('data.versions.0.body', 'En TecnoBarrio limpiamos tu equipo.')->json('data.id');
        $this->api('GET', "/contenidos/{$id}", token: $token)->assertOk()->assertJsonMissingPath('data.final_prompt_sent');
        $this->api('GET', '/contenidos', token: $token)->assertOk()->assertJsonCount(1, 'data');

        // Con contenidos generados, el producto se desactiva en lugar de borrarse.
        $this->api('DELETE', "/catalogo/{$item->id}", token: $token)->assertOk()->assertJsonPath('data.is_active', false);
    }

    public function test_si_la_ia_falla_responde_502_y_registra_la_solicitud(): void
    {
        [$manager, , $audience, $item] = $this->managerWithCompany();
        $this->fakeGemini(status: 429);

        $this->api('POST', '/contenidos', $this->generationPayload($audience, $item), $this->token($manager))
            ->assertStatus(502)->assertJsonPath('data.status', 'failed');
        $this->assertSame(1, ContentRequest::where('status', 'failed')->count());
    }
}
