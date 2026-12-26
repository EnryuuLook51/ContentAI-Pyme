<?php

namespace Tests\Feature;

use App\Models\ContentRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\PublicAccountSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoAccountsTest extends TestCase
{
    private function admin(): User
    {
        return User::where('email', 'admin@contentai-pyme.local')->firstOrFail();
    }

    private function deploy(?string $password): void
    {
        config(['app.public_deployment' => true, 'app.demo_password' => $password]);
        $this->seed(DemoSeeder::class);
    }

    public function test_en_local_usa_la_clave_de_demostracion(): void
    {
        $this->seed(DemoSeeder::class);
        $this->assertTrue(Hash::check(DemoSeeder::PASSWORD, $this->admin()->password));
    }

    public function test_volver_a_desplegar_no_repone_clave_ni_estado(): void
    {
        $this->deploy('Inicial2026x');
        $this->admin()->update(['password' => 'Cambiada2026x', 'is_active' => false]);

        $this->deploy('Inicial2026x');
        $this->assertTrue(Hash::check('Cambiada2026x', $this->admin()->password));
        $this->assertFalse($this->admin()->is_active);
    }

    public function test_un_despliegue_publico_nunca_crea_cuentas_con_la_clave_publicada(): void
    {
        $this->deploy(DemoSeeder::PASSWORD);
        $this->assertSame(0, User::all()->filter(fn ($u) => Hash::check(DemoSeeder::PASSWORD, $u->password))->count());
    }

    public function test_reemplaza_la_clave_publica_que_quedo_de_despliegues_anteriores(): void
    {
        $this->seed(DemoSeeder::class);
        $this->deploy('Inicial2026x');
        $this->assertTrue(Hash::check('Inicial2026x', $this->admin()->password));
    }

    public function test_la_cuenta_publica_no_administra_ni_ve_el_estudio(): void
    {
        config(['app.public_deployment' => true, 'app.demo_password' => 'Inicial2026x']);
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', ['email' => User::PUBLIC_ACCOUNT_EMAIL, 'password' => PublicAccountSeeder::PASSWORD])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.interactions.index'))->assertForbidden();
        $this->get(route('contents.show', ContentRequest::study()->first()))->assertNotFound();
        $this->get(route('generate.create'))->assertOk()->assertSee('Librería El Lápiz');
        // Ninguna otra cuenta comparte la contraseña pública.
        $this->assertSame(1, User::all()->filter(fn ($u) => Hash::check(PublicAccountSeeder::PASSWORD, $u->password))->count());
    }

    public function test_la_cuenta_publica_tiene_un_limite_diario_de_generaciones(): void
    {
        config(['app.public_account_daily_generations' => 2]);
        $this->seed(PublicAccountSeeder::class);
        $this->fakeGemini();
        $user = User::where('email', User::PUBLIC_ACCOUNT_EMAIL)->first();
        $payload = $this->generationPayload($user->ownedCompany->targetAudiences()->first(), $user->ownedCompany->catalogItems()->first());

        $this->actingAs($user);
        $this->post(route('generate.store'), $payload)->assertRedirect();
        $this->post(route('generate.store'), $payload)->assertRedirect();
        $this->travel(5)->minutes();
        $this->post(route('generate.store'), $payload)->assertTooManyRequests();
        $this->travel(1)->days();
        $this->post(route('generate.store'), $payload)->assertRedirect();
    }
}
