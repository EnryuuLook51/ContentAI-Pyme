<?php

namespace Tests;

use App\Models\Company;
use App\Models\ContentType;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        config([
            'services.gemini.key' => 'clave-de-prueba-NO-REAL',
            'services.gemini.model' => 'gemini-test-model',
        ]);
        Http::preventStrayRequests(); // ninguna prueba llama a la API real
    }

    protected function makeUser(string $role, array $attrs = []): User
    {
        static $n = 0;
        $n++;

        return User::create([
            'role_id' => Role::where('slug', $role)->value('id'),
            'name' => "Usuario {$n}",
            'email' => "u{$n}@test.local",
            'password' => 'Secreta123',
            'is_active' => true,
            ...$attrs,
        ]);
    }

    /** Gestor PYME con empresa completa (marca, público y un servicio activo). */
    protected function managerWithCompany(string $name = 'TecnoBarrio'): array
    {
        $user = $this->makeUser(User::MANAGER);
        $company = Company::create([
            'user_id' => $user->id, 'business_name' => $name, 'economic_sector' => 'Soporte TI',
            'business_description' => 'Mantenimiento de computadoras', 'value_proposition' => 'Atención el mismo día',
            'location' => 'Chimbote', 'is_synthetic' => true,
        ]);
        $company->brandIdentity()->create([
            'communication_tone' => 'Cercano y profesional', 'writing_style' => 'Claro',
            'brand_values' => 'Confianza', 'restricted_terms' => 'No prometer que nunca fallará',
        ]);
        $audience = $company->targetAudiences()->create([
            'segment_name' => 'Pequeños negocios', 'customer_type' => 'B2B',
            'demographic_profile' => 'Bodegas de la zona', 'needs_and_pain_points' => 'Equipos lentos',
        ]);
        $item = $company->catalogItems()->create([
            'target_audience_id' => $audience->id, 'item_type' => 'service', 'name' => 'Mantenimiento preventivo',
            'category' => 'Mantenimiento', 'description' => 'Limpieza interna', 'features' => 'Limpieza de polvo',
            'benefits' => 'Previene fallas por polvo',
        ]);

        return [$user, $company->fresh(), $audience, $item];
    }

    /** Respuesta simulada de generateContent con el formato real de la API de Gemini. */
    protected function fakeGemini(?array $json = null, int $status = 200): void
    {
        $json ??= ['titulo' => '¿Tu computadora se calienta?', 'cuerpo' => 'En TecnoBarrio limpiamos tu equipo.', 'llamado_accion' => 'Escríbenos por WhatsApp', 'hashtags' => '#Chimbote #Mantenimiento'];
        Http::fake([
            'generativelanguage.googleapis.com/*' => $status === 200
                ? Http::response([
                    'candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => json_encode($json, JSON_UNESCAPED_UNICODE)]]], 'finishReason' => 'STOP']],
                    'usageMetadata' => ['promptTokenCount' => 321, 'candidatesTokenCount' => 87, 'totalTokenCount' => 408],
                    'modelVersion' => 'gemini-test-model-001',
                ])
                : Http::response(['error' => ['code' => $status, 'message' => 'Resource exhausted', 'status' => 'RESOURCE_EXHAUSTED']], $status),
        ]);
    }

    protected function generationPayload($audience, $item, array $extra = []): array
    {
        return [
            'catalog_item_id' => $item->id,
            'target_audience_id' => $audience->id,
            'content_type_id' => ContentType::where('slug', 'social_media_post')->value('id'),
            'user_instruction' => 'Conseguir consultas sobre el servicio',
            'prompt_strategy' => 'contextualized_pyme',
            ...$extra,
        ];
    }
}
