<?php

namespace Tests\Feature\UX;

use App\Models\Referral;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BLOCK 1 — USER REGISTRATION JOURNEY
 *
 * Verifies the complete user registration experience:
 * landing page visibility, registration flow, referral code assignment,
 * and email verification state.
 */
class UserRegistrationJourneyTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────
    // LANDING PAGE
    // ──────────────────────────────────────────────

    /** @test */
    public function la_landing_page_carga_para_usuarios_invitados(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
    }

    /** @test */
    public function la_landing_muestra_boton_de_login_y_registro_para_invitados(): void
    {
        // From welcome.blade.php:
        // Guest nav shows: <a href="{{ route('login') }}" ...>Login</a>
        // and: <a href="{{ route('register') }}" ...>Create_Identity</a>
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Login');
        $response->assertSee('Create_Identity');
    }

    /** @test */
    public function la_landing_muestra_nombre_del_usuario_autenticado(): void
    {
        $user = User::factory()->create([
            'name'              => 'TestNode Alpha',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/');
        $response->assertStatus(200);
        $response->assertSee('TestNode Alpha');
    }

    // ──────────────────────────────────────────────
    // REGISTRATION PAGE
    // ──────────────────────────────────────────────

    /** @test */
    public function la_pagina_de_registro_carga_correctamente(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
    }

    /** @test */
    public function registro_exitoso_redirige_al_home(): void
    {
        // AuthController::register() calls redirect('/') after creating user
        $response = $this->post('/register', [
            'name'                  => 'New Node',
            'email'                 => 'newnode@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
        ]);

        $response->assertRedirect('/');
    }

    /** @test */
    public function registro_crea_codigo_de_referido_automaticamente(): void
    {
        // AffiliateService::generateReferralCode() is called in register()
        $this->post('/register', [
            'name'                  => 'Code Node',
            'email'                 => 'codenode@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
        ]);

        $user = User::where('email', 'codenode@lava.core')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->referral_code);
        $this->assertNotEmpty($user->referral_code);
    }

    /** @test */
    public function registro_con_ref_code_valido_asigna_referidor(): void
    {
        // Create a referrer with a known referral code
        $referrer = User::factory()->create([
            'referral_code'     => 'REF99TEST',
            'email_verified_at' => now(),
        ]);

        $this->post('/register?ref=REF99TEST', [
            'name'                  => 'Referred Node',
            'email'                 => 'referred@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
        ]);

        $newUser = User::where('email', 'referred@lava.core')->first();
        $this->assertNotNull($newUser);
        $this->assertDatabaseHas('referrals', [
            'referrer_id'        => $referrer->id,
            'referred_id'        => $newUser->id,
            'referral_code_used' => 'REF99TEST',
        ]);
    }

    /** @test */
    public function registro_con_ref_code_inexistente_no_falla(): void
    {
        // AffiliateService::trackReferral silently skips invalid codes
        $response = $this->post('/register?ref=INVALIDCODE999', [
            'name'                  => 'Safe Node',
            'email'                 => 'safe@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
        ]);

        // Should redirect to home without error
        $response->assertRedirect('/');

        $user = User::where('email', 'safe@lava.core')->first();
        $this->assertNotNull($user);
        $this->assertDatabaseMissing('referrals', ['referred_id' => $user->id]);
    }

    // ──────────────────────────────────────────────
    // EMAIL VERIFICATION STATE
    // ──────────────────────────────────────────────

    /** @test */
    public function despues_del_registro_el_usuario_ve_aviso_de_verificacion(): void
    {
        // After registering, user is logged in but unverified.
        // /email/verify should return 200 (shows verification notice).
        $this->post('/register', [
            'name'                  => 'Unverified Node',
            'email'                 => 'unverified@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
        ]);

        // Follow the redirect to home first to ensure session is established
        $user = User::where('email', 'unverified@lava.core')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);

        $response = $this->actingAs($user)->get('/email/verify');
        $response->assertStatus(200);
        // The view shows verification prompt
        $response->assertSee('IDENTITY_PENDING');
    }

    /** @test */
    public function pagina_de_verificacion_carga_para_usuario_no_verificado(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/email/verify');
        $response->assertStatus(200);
        $response->assertSee('IDENTITY_PENDING');
    }

    /** @test */
    public function usuario_ya_verificado_es_redirigido_desde_verify(): void
    {
        // From routes/web.php: verified user is redirected to profile.edit
        // with 'EMAIL_ALREADY_VERIFIED' status
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/email/verify');
        $response->assertRedirect(route('profile.edit'));
    }
}
