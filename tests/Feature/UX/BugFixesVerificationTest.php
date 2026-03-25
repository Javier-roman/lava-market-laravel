<?php

namespace Tests\Feature\UX;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BLOQUE 6 — BUG FIXES VERIFICATION
 *
 * Verifica que los 3 bugs críticos de UX y los 3 TODOs
 * detectados en la auditoría anterior están correctamente resueltos.
 *
 * BUG 1: Registro bloqueado sin ratón → eliminado
 * BUG 2: Cambio de email sin re-verificación → corregido
 * BUG 3: Forgot password mostraba clave de traducción cruda → corregido
 * TODO 1: Flash de bienvenida tras registro → añadido
 * TODO 2: Logout redirigía a /login en vez de / → corregido
 * TODO 3: Flash invisible en el perfil → añadido
 */
class BugFixesVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attrs));
    }

    // ══════════════════════════════════════════════════════════════
    // BUG 1 — Registro no requiere movimiento de ratón
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function registro_funciona_sin_movement_seed(): void
    {
        // Antes: el botón era type="button" y bloqueaba si trace.length < 20
        // Ahora: type="submit" normal, movement_seed es opcional
        $response = $this->post('/register', [
            'name'                  => 'Node Sin Raton',
            'email'                 => 'noraton@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
            // movement_seed deliberadamente ausente
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'noraton@lava.core']);
    }

    /** @test */
    public function registro_funciona_con_movement_seed_vacio(): void
    {
        $response = $this->post('/register', [
            'name'                  => 'Node Teclado',
            'email'                 => 'teclado@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
            'movement_seed'         => '', // vacío — usuario de teclado
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'teclado@lava.core']);
    }

    /** @test */
    public function registro_funciona_con_movement_seed_presente(): void
    {
        // Con ratón — también debe funcionar
        $response = $this->post('/register', [
            'name'                  => 'Node Con Raton',
            'email'                 => 'conraton@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
            'movement_seed'         => '120340012245100142050', // seed simulado
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'conraton@lava.core']);
    }

    // ══════════════════════════════════════════════════════════════
    // BUG 2 — Cambio de email requiere re-verificación
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function cambiar_email_invalida_la_verificacion(): void
    {
        // Antes: update() guardaba el email sin tocar email_verified_at
        // Ahora: email_verified_at se pone a null si el email cambia
        $user = $this->verifiedUser(['email' => 'original@lava.core']);
        $this->assertNotNull($user->email_verified_at);

        $this->actingAs($user)->putJson(route('profile.update'), [
            'name'  => $user->name,
            'email' => 'nuevo@lava.core',
        ]);

        $user->refresh();
        $this->assertNull($user->email_verified_at,
            'email_verified_at debe ser null tras cambiar el email');
    }

    /** @test */
    public function cambiar_email_devuelve_mensaje_de_verificacion_requerida(): void
    {
        $user = $this->verifiedUser(['email' => 'original2@lava.core']);

        $response = $this->actingAs($user)->putJson(route('profile.update'), [
            'name'  => $user->name,
            'email' => 'nuevo2@lava.core',
        ]);

        $response->assertJson(['message' => 'EMAIL_UPDATED_VERIFICATION_REQUIRED']);
    }

    /** @test */
    public function cambiar_email_incluye_redirect_en_la_respuesta_json(): void
    {
        // Alpine.js necesita saber adónde redirigir al usuario
        $user = $this->verifiedUser(['email' => 'original3@lava.core']);

        $response = $this->actingAs($user)->putJson(route('profile.update'), [
            'name'  => $user->name,
            'email' => 'nuevo3@lava.core',
        ]);

        $response->assertJsonStructure(['message', 'redirect']);
        $this->assertStringContainsString('email/verify', $response->json('redirect'));
    }

    /** @test */
    public function no_cambiar_email_devuelve_identity_sync_complete(): void
    {
        // Si el email NO cambia, el flujo normal sigue siendo el mismo
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->putJson(route('profile.update'), [
            'name'  => 'Nombre Nuevo',
            'email' => $user->email, // mismo email
        ]);

        $response->assertJson(['message' => 'IDENTITY_SYNC_COMPLETE']);
        // email_verified_at no debe cambiar
        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
    }

    /** @test */
    public function cambiar_email_actualiza_el_email_en_bd(): void
    {
        $user = $this->verifiedUser(['email' => 'before@lava.core']);

        $this->actingAs($user)->putJson(route('profile.update'), [
            'name'  => $user->name,
            'email' => 'after@lava.core',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'after@lava.core']);
        $this->assertDatabaseMissing('users', [
            'email'             => 'before@lava.core',
            'email_verified_at' => now()->toDateTimeString(),
        ]);
    }

    // ══════════════════════════════════════════════════════════════
    // BUG 3 — Forgot password no muestra claves de traducción
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function forgot_password_no_muestra_passwords_sent_crudo(): void
    {
        // Antes: la vista mostraba literalmente "passwords.sent"
        // Ahora: se mapea a un mensaje legible
        $response = $this->followingRedirects()->post('/forgot-password', [
            'email' => 'cualquiera@lava.core',
        ]);

        $response->assertDontSee('passwords.sent');
        $response->assertDontSee('passwords.throttled');
        $response->assertDontSee('passwords.user');
    }

    /** @test */
    public function forgot_password_muestra_mensaje_legible_tras_envio(): void
    {
        User::factory()->create(['email' => 'existe@lava.core']);

        $response = $this->followingRedirects()
            ->withHeader('Referer', url('/forgot-password'))
            ->post('/forgot-password', [
                'email' => 'existe@lava.core',
            ]);

        // Debe mostrar el mensaje traducido, no la clave
        $response->assertSee('LINK_TRANSMITTED');
    }

    // ══════════════════════════════════════════════════════════════
    // TODO 1 — Flash de bienvenida tras registro
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function registro_exitoso_guarda_flash_de_bienvenida(): void
    {
        // Antes: redirect('/') sin ningún flash
        // Ahora: redirect('/')->with('status', 'IDENTITY_CREATED...')
        $response = $this->post('/register', [
            'name'                  => 'Flash Node',
            'email'                 => 'flash@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
        ]);

        $response->assertSessionHas('status');
    }

    /** @test */
    public function flash_de_registro_contiene_instruccion_de_verificacion(): void
    {
        $this->post('/register', [
            'name'                  => 'Flash Node 2',
            'email'                 => 'flash2@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
        ]);

        $status = session('status');
        $this->assertStringContainsString('IDENTITY_CREATED', $status);
    }

    // ══════════════════════════════════════════════════════════════
    // TODO 2 — Logout redirige a / no a /login
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function logout_redirige_a_la_landing_no_al_login(): void
    {
        // Antes: redirect('/login')
        // Ahora: redirect('/')
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect('/');
        $this->assertNotEquals(
            route('login'),
            $response->headers->get('Location'),
            'El logout no debe redirigir al login — va a la landing'
        );
    }

    /** @test */
    public function despues_del_logout_la_landing_es_accesible(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)->post(route('logout'));

        // La landing debe cargar correctamente para el usuario desconectado
        $response = $this->get('/');
        $response->assertStatus(200);
    }

    // ══════════════════════════════════════════════════════════════
    // TODO 3 — Flash visible en el perfil
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function perfil_muestra_flash_email_already_verified(): void
    {
        // Usuario verificado visita /email/verify → redirige al perfil con flash
        // El perfil debe mostrar ese flash
        $user = $this->verifiedUser();

        // Simulamos que llega al perfil con el flash en sesión
        $response = $this->actingAs($user)
            ->withSession(['status' => 'EMAIL_ALREADY_VERIFIED'])
            ->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('EMAIL_ALREADY_VERIFIED');
    }

    /** @test */
    public function perfil_muestra_flash_email_updated(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)
            ->withSession(['status' => 'EMAIL_UPDATED: Verifica tu nueva dirección para continuar.'])
            ->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('EMAIL_UPDATED');
    }

    /** @test */
    public function perfil_carga_sin_errores_sin_flash(): void
    {
        // Sin flash de sesión, el perfil carga igualmente
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertDontSee('undefined');
    }
}
