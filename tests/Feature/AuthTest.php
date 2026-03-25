<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_AUTH_TESTS
 *
 * Comprueba que el sistema de autenticación funciona correctamente:
 * registro, login, logout, protección de rutas y verificación de email.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────────────────────
    // REGISTRO
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function usuario_puede_registrarse_correctamente(): void
    {
        $response = $this->post(route('register'), [
            'name'                  => 'Test User',
            'email'                 => 'test@lava.core',
            'password'              => 'Lava#Secure99!',
            'password_confirmation' => 'Lava#Secure99!',
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'test@lava.core']);
        $this->assertAuthenticated();
    }

    /** @test */
    public function registro_falla_con_email_duplicado(): void
    {
        User::factory()->create(['email' => 'duplicado@lava.core']);

        $response = $this->post(route('register'), [
            'name'                  => 'Otro User',
            'email'                 => 'duplicado@lava.core',
            'password'              => 'Lava#Secure99!',
            'password_confirmation' => 'Lava#Secure99!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test */
    public function registro_falla_con_password_corta(): void
    {
        $response = $this->post(route('register'), [
            'name'                  => 'Test User',
            'email'                 => 'test@lava.core',
            'password'              => '123',
            'password_confirmation' => '123',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    // ──────────────────────────────────────────────────────────────
    // LOGIN
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function usuario_puede_hacer_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('mipassword123'),
        ]);

        $response = $this->post(route('login'), [
            'email'    => $user->email,
            'password' => 'mipassword123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function login_falla_con_credenciales_incorrectas(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('passwordcorrecta'),
        ]);

        $response = $this->post(route('login'), [
            'email'    => $user->email,
            'password' => 'passwordincorrecta',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // ──────────────────────────────────────────────────────────────
    // LOGOUT
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function usuario_puede_hacer_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
             ->post(route('logout'))
             ->assertRedirect('/');

        $this->assertGuest();
    }

    // ──────────────────────────────────────────────────────────────
    // PROTECCIÓN DE RUTAS
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function invitado_no_puede_acceder_al_perfil(): void
    {
        $this->get(route('profile.edit'))
             ->assertRedirect(route('login'));
    }

    /** @test */
    public function invitado_no_puede_acceder_al_admin(): void
    {
        $this->get(route('admin.dashboard'))
             ->assertRedirect(route('login'));
    }

    /** @test */
    public function usuario_sin_rol_admin_no_puede_acceder_al_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
             ->get(route('admin.dashboard'))
             ->assertForbidden();
    }

    /** @test */
    public function admin_puede_acceder_al_panel_god_mode(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $role  = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);
        $admin->roles()->attach($role->id, ['granted_by_id' => null, 'granted_at' => now()]);

        $this->actingAs($admin)
             ->get(route('admin.dashboard'))
             ->assertOk();
    }

    // ──────────────────────────────────────────────────────────────
    // VERIFICACIÓN DE EMAIL
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function usuario_no_verificado_no_puede_ver_perfil(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
             ->get(route('profile.edit'))
             ->assertRedirect(route('verification.notice'));
    }

    /** @test */
    public function usuario_verificado_puede_ver_perfil(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
             ->get(route('profile.edit'))
             ->assertOk();
    }
}
