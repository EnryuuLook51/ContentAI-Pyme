<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    public function test_una_empresa_no_ve_ni_edita_registros_de_otra(): void
    {
        [$userA] = $this->managerWithCompany('Empresa A');
        [, , $audienceB, $itemB] = $this->managerWithCompany('Empresa B');

        $this->actingAs($userA)->get(route('catalog.edit', $itemB))->assertNotFound();
        $this->actingAs($userA)->put(route('catalog.update', $itemB), ['name' => 'X'])->assertNotFound();
        $this->actingAs($userA)->delete(route('audiences.destroy', $audienceB))->assertNotFound();
        $this->assertDatabaseHas('catalog_items', ['id' => $itemB->id, 'name' => 'Mantenimiento preventivo']);
    }

    public function test_no_se_puede_generar_con_productos_de_otra_empresa(): void
    {
        [$userA, , $audienceA] = $this->managerWithCompany('Empresa A');
        [, , , $itemB] = $this->managerWithCompany('Empresa B');

        $this->actingAs($userA)->post(route('generate.store'), $this->generationPayload($audienceA, $itemB))
            ->assertSessionHasErrors('catalog_item_id');
        $this->assertDatabaseCount('content_requests', 0);
    }

    public function test_el_creador_de_contenido_genera_pero_no_edita_el_perfil(): void
    {
        [, $company] = $this->managerWithCompany();
        $creator = $this->makeUser(User::CREATOR, ['company_id' => $company->id]);

        $this->actingAs($creator)->get(route('generate.create'))->assertOk();
        $this->actingAs($creator)->get(route('company.edit'))->assertForbidden();
        $this->actingAs($creator)->get(route('catalog.index'))->assertForbidden();
    }

    public function test_el_evaluador_no_accede_a_modulos_de_empresa_ni_admin(): void
    {
        $evaluator = $this->makeUser(User::EVALUATOR);
        $this->actingAs($evaluator)->get(route('generate.create'))->assertForbidden();
        $this->actingAs($evaluator)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($evaluator)->get(route('evaluations.index'))->assertOk();
    }

    public function test_solo_el_admin_gestiona_usuarios(): void
    {
        [$manager] = $this->managerWithCompany();
        $this->actingAs($manager)->get(route('admin.users.index'))->assertForbidden();

        $admin = $this->makeUser(User::ADMIN);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.users.toggle', $manager))->assertRedirect();
        $this->assertFalse($manager->fresh()->is_active);
    }

    public function test_gestor_sin_empresa_es_enviado_a_registrarla(): void
    {
        $manager = $this->makeUser(User::MANAGER);
        $this->actingAs($manager)->get(route('catalog.index'))->assertRedirect(route('company.edit'));
    }
}
