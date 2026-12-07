<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/panel')->assertRedirect('/login');
    }

    public function test_inicio_de_sesion_correcto(): void
    {
        $user = $this->makeUser(User::MANAGER);
        $this->post('/login', ['email' => $user->email, 'password' => 'Secreta123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'LOGIN', 'user_id' => $user->id]);
    }

    public function test_credenciales_incorrectas_no_revelan_si_existe_la_cuenta(): void
    {
        $user = $this->makeUser(User::MANAGER);
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'otra'])
            ->assertRedirect('/login')->assertSessionHasErrors(['email' => 'Correo o contraseña incorrectos.']);
        $this->assertGuest();
    }

    public function test_usuario_desactivado_no_puede_iniciar_sesion(): void
    {
        $user = $this->makeUser(User::MANAGER, ['is_active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'Secreta123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_usuario_desactivado_con_sesion_abierta_es_expulsado(): void
    {
        $user = $this->makeUser(User::MANAGER);
        $this->actingAs($user);
        $user->update(['is_active' => false]);
        $this->get('/panel')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_cerrar_sesion(): void
    {
        $user = $this->makeUser(User::MANAGER);
        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_formulario_sin_token_csrf_es_rechazado(): void
    {
        // Laravel desactiva CSRF en pruebas; se reactiva para comprobar la protección real.
        $this->withMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $user = $this->makeUser(User::MANAGER);
        $this->app->instance('env', 'local');
        $this->post('/login', ['email' => $user->email, 'password' => 'Secreta123'])->assertStatus(419);
    }
}
