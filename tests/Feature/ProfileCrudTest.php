<?php

namespace Tests\Feature;

use App\Models\CatalogItem;
use App\Models\ContentRequest;
use App\Models\User;
use Tests\TestCase;

class ProfileCrudTest extends TestCase
{
    public function test_gestor_registra_empresa_y_marca(): void
    {
        $manager = $this->makeUser(User::MANAGER);
        $this->actingAs($manager)->put(route('company.update'), [
            'company' => ['business_name' => 'Panadería La Espiga', 'economic_sector' => 'Panadería', 'business_description' => 'Pan artesanal', 'value_proposition' => 'Pan caliente tres veces al día'],
            'brand' => ['communication_tone' => 'Familiar', 'writing_style' => 'Cálido', 'brand_values' => 'Tradición'],
        ])->assertRedirect(route('company.edit'))->assertSessionHas('success');

        $this->assertDatabaseHas('companies', ['user_id' => $manager->id, 'business_name' => 'Panadería La Espiga']);
        $this->assertDatabaseHas('brand_identities', ['communication_tone' => 'Familiar']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'CREATE_COMPANY']);
    }

    public function test_validaciones_del_servidor_en_empresa(): void
    {
        $manager = $this->makeUser(User::MANAGER);
        $this->actingAs($manager)->put(route('company.update'), [
            'company' => ['business_name' => '', 'tax_id' => '123', 'website_url' => 'no-es-url'],
            'brand' => [],
        ])->assertSessionHasErrors(['company.business_name', 'company.tax_id', 'company.website_url', 'brand.communication_tone']);
        $this->assertDatabaseCount('companies', 0);
    }

    public function test_crud_completo_de_producto_o_servicio(): void
    {
        [$manager, $company, $audience] = $this->managerWithCompany();
        $data = ['item_type' => 'product', 'name' => 'Teclado USB', 'category' => 'Accesorios', 'description' => 'Teclado en español',
            'features' => '104 teclas', 'benefits' => 'Escritura cómoda', 'target_audience_id' => $audience->id, 'is_active' => '1'];

        $this->actingAs($manager)->post(route('catalog.store'), $data)->assertRedirect(route('catalog.index'));
        $item = CatalogItem::where('name', 'Teclado USB')->firstOrFail();
        $this->assertSame($company->id, $item->company_id);

        $this->actingAs($manager)->get(route('catalog.index'))->assertOk()->assertSee('Teclado USB');
        $this->actingAs($manager)->put(route('catalog.update', $item), [...$data, 'name' => 'Teclado USB en español'])->assertRedirect();
        $this->assertSame('Teclado USB en español', $item->fresh()->name);

        $this->actingAs($manager)->delete(route('catalog.destroy', $item))->assertRedirect();
        $this->assertDatabaseMissing('catalog_items', ['id' => $item->id]);
    }

    public function test_producto_con_contenido_generado_se_desactiva_en_lugar_de_eliminarse(): void
    {
        [$manager, $company, $audience, $item] = $this->managerWithCompany();
        ContentRequest::create(['company_id' => $company->id, 'user_id' => $manager->id, 'content_type_id' => \App\Models\ContentType::value('id'), 'catalog_item_id' => $item->id,
            'prompt_strategy' => 'baseline_generic', 'user_instruction' => 'x', 'final_prompt_sent' => 'x', 'llm_model' => 'm', 'status' => 'completed']);

        $this->actingAs($manager)->delete(route('catalog.destroy', $item))->assertSessionHas('warning');
        $this->assertFalse($item->fresh()->is_active);
    }

    public function test_campana_rechaza_fecha_fin_anterior_al_inicio(): void
    {
        [$manager] = $this->managerWithCompany();
        $this->actingAs($manager)->post(route('campaigns.store'), [
            'name' => 'Navidad', 'objective' => 'Ventas', 'key_message' => 'Regala tecnología', 'status' => 'draft',
            'start_date' => '2026-12-20', 'end_date' => '2026-12-01',
        ])->assertSessionHasErrors('end_date');
        $this->assertDatabaseCount('campaigns', 0);
    }

    public function test_crud_de_publico_objetivo(): void
    {
        [$manager] = $this->managerWithCompany();
        $this->actingAs($manager)->post(route('audiences.store'), [
            'segment_name' => 'Estudiantes', 'customer_type' => 'B2C', 'demographic_profile' => 'Universitarios', 'needs_and_pain_points' => 'Laptops lentas',
        ])->assertRedirect(route('audiences.index'));
        $this->assertDatabaseHas('target_audiences', ['segment_name' => 'Estudiantes']);

        $this->actingAs($manager)->post(route('audiences.store'), ['segment_name' => '', 'customer_type' => 'OTRO'])
            ->assertSessionHasErrors(['segment_name', 'customer_type', 'demographic_profile']);
    }
}
