<?php

namespace Tests\Feature\UX;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BLOCK 2 — LOGIN AND NAVIGATION JOURNEY
 *
 * Verifies the login/logout flow, error messaging, and navigation
 * to key pages in the market.
 */
class UserLoginJourneyTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────
    // LOGIN PAGE
    // ──────────────────────────────────────────────

    /** @test */
    public function pagina_de_login_carga_correctamente(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    /** @test */
    public function login_exitoso_redirige_al_home(): void
    {
        $user = User::factory()->create([
            'email'             => 'testnode@lava.core',
            'password'          => bcrypt('Str0ng!Pass#99'),
            'email_verified_at' => now(),
        ]);

        // AuthController::login() calls redirect()->intended('/') which defaults to '/'
        $response = $this->post('/login', [
            'email'    => 'testnode@lava.core',
            'password' => 'Str0ng!Pass#99',
        ]);

        $response->assertRedirect('/');
    }

    /** @test */
    public function login_fallido_muestra_mensaje_de_error_claro(): void
    {
        // AuthController::login() returns withErrors(['email' => 'IDENTITY_MISMATCH: ...'])
        User::factory()->create([
            'email'    => 'exists@lava.core',
            'password' => bcrypt('Str0ng!Pass#99'),
        ]);

        $response = $this->post('/login', [
            'email'    => 'exists@lava.core',
            'password' => 'WrongPassword!99',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /** @test */
    public function usuario_autenticado_no_puede_ver_pagina_de_login(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        // Guest middleware redirects authenticated users away from /login
        $response = $this->actingAs($user)->get('/login');
        $response->assertRedirect();
        $this->assertFalse($response->isOk());
    }

    /** @test */
    public function usuario_autenticado_no_puede_ver_pagina_de_registro(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        // Guest middleware redirects authenticated users away from /register
        $response = $this->actingAs($user)->get('/register');
        $response->assertRedirect();
        $this->assertFalse($response->isOk());
    }

    /** @test */
    public function logout_redirige_al_home(): void
    {
        // AuthController::logout() returns redirect('/')
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->post('/logout');
        $response->assertRedirect('/');
    }

    /** @test */
    public function despues_del_logout_el_usuario_es_invitado(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post('/logout');

        $this->assertGuest();
    }

    /** @test */
    public function login_con_remember_me_funciona(): void
    {
        User::factory()->create([
            'email'             => 'remember@lava.core',
            'password'          => bcrypt('Str0ng!Pass#99'),
            'email_verified_at' => now(),
        ]);

        // Auth::attempt() passes remember=true
        $response = $this->post('/login', [
            'email'    => 'remember@lava.core',
            'password' => 'Str0ng!Pass#99',
            'remember' => '1',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
    }

    // ──────────────────────────────────────────────
    // FORGOT PASSWORD
    // ──────────────────────────────────────────────

    /** @test */
    public function pagina_de_forgot_password_carga_correctamente(): void
    {
        $response = $this->get('/forgot-password');
        $response->assertStatus(200);
    }

    /** @test */
    public function solicitud_de_reset_devuelve_mismo_status_para_email_real_e_inventado(): void
    {
        // AuthController::sendResetLink() always returns the same response
        // regardless of whether the email exists (prevents enumeration)
        User::factory()->create(['email' => 'real@lava.core']);

        $responseReal = $this->post('/forgot-password', ['email' => 'real@lava.core']);
        $responseFake = $this->post('/forgot-password', ['email' => 'fake@lava.core']);

        $this->assertEquals(
            $responseReal->getStatusCode(),
            $responseFake->getStatusCode()
        );
    }

    // ──────────────────────────────────────────────
    // MARKET PAGE
    // ──────────────────────────────────────────────

    /** @test */
    public function pagina_del_market_carga_para_invitados(): void
    {
        // Route: GET /market → products.index — no auth required
        $response = $this->get('/market');
        $response->assertStatus(200);
    }

    /** @test */
    public function pagina_del_market_carga_para_usuarios_verificados(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get('/market');
        $response->assertStatus(200);
    }
}
