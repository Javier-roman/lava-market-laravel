<?php

namespace Tests\Feature\UX;

use App\Models\Order;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BLOCK 3 — PROFILE JOURNEY
 *
 * Verifies the profile page, data display, update flows,
 * ticket API, download vault, and affiliate data.
 */
class UserProfileJourneyTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
            'referral_code'     => 'TESTCODE99',
        ], $attrs));
    }

    // ──────────────────────────────────────────────
    // PROFILE PAGE DISPLAYS
    // ──────────────────────────────────────────────

    /** @test */
    public function perfil_muestra_nombre_del_usuario(): void
    {
        $user = $this->verifiedUser(['name' => 'NodeAlpha']);

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertStatus(200);
        $response->assertSee('NodeAlpha');
    }

    /** @test */
    public function perfil_muestra_email_del_usuario(): void
    {
        $user = $this->verifiedUser(['email' => 'alpha@lava.core']);

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertStatus(200);
        $response->assertSee('alpha@lava.core');
    }

    /** @test */
    public function perfil_muestra_codigo_de_referido(): void
    {
        $user = $this->verifiedUser(['referral_code' => 'MYREFCODE1']);

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertStatus(200);
        $response->assertSee('MYREFCODE1');
    }

    // ──────────────────────────────────────────────
    // PROFILE UPDATE
    // ──────────────────────────────────────────────

    /** @test */
    public function actualizar_nombre_muestra_mensaje_de_confirmacion(): void
    {
        // ProfileController::update() returns JSON {'message': 'IDENTITY_SYNC_COMPLETE'}
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->putJson(route('profile.update'), [
            'name'  => 'Updated Node',
            'email' => $user->email,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'IDENTITY_SYNC_COMPLETE']);
    }

    /** @test */
    public function actualizar_email_envia_de_vuelta_a_verificacion_o_permite_cambio(): void
    {
        // UpdateProfileRequest only validates uniqueness.
        // The controller just calls user->update() with validated data.
        // The update succeeds with 200 JSON response.
        $user = $this->verifiedUser(['email' => 'original@lava.core']);

        $response = $this->actingAs($user)->putJson(route('profile.update'), [
            'name'  => $user->name,
            'email' => 'newemail@lava.core',
        ]);

        // Cambiar el email requiere re-verificación: el controlador devuelve
        // EMAIL_UPDATED_VERIFICATION_REQUIRED (fix implementado en sprint de bugs)
        $response->assertStatus(200);
        $response->assertJson(['message' => 'EMAIL_UPDATED_VERIFICATION_REQUIRED']);
    }

    // ──────────────────────────────────────────────
    // PASSWORD UPDATE
    // ──────────────────────────────────────────────

    /** @test */
    public function cambio_de_password_exitoso_muestra_confirmacion(): void
    {
        // ProfileController::updatePassword() returns JSON {'message': 'SECURITY_PROTOCOLS_UPDATED'}
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('OldPass!99x'),
        ]);

        $response = $this->actingAs($user)->putJson(route('profile.password.update'), [
            'current_password'      => 'OldPass!99x',
            'password'              => 'NewStr0ng!Pass#88',
            'password_confirmation' => 'NewStr0ng!Pass#88',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'SECURITY_PROTOCOLS_UPDATED']);
    }

    /** @test */
    public function cambio_de_password_con_confirmacion_incorrecta_da_error(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('OldPass!99x'),
        ]);

        $response = $this->actingAs($user)->putJson(route('profile.password.update'), [
            'current_password'      => 'OldPass!99x',
            'password'              => 'NewStr0ng!Pass#88',
            'password_confirmation' => 'DoesNotMatch!88',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('password');
    }

    // ──────────────────────────────────────────────
    // TICKETS API
    // ──────────────────────────────────────────────

    /** @test */
    public function api_de_tickets_devuelve_array_json(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->getJson(route('api.my-tickets'));
        $response->assertStatus(200);
        $response->assertJsonStructure(['tickets']);
        $this->assertIsArray($response->json('tickets'));
    }

    /** @test */
    public function api_de_tickets_solo_muestra_tickets_del_usuario_autenticado(): void
    {
        $userA = $this->verifiedUser();
        $userB = $this->verifiedUser(['email' => 'userbbb@lava.core', 'referral_code' => 'BBBCODE11']);

        // Create 2 tickets for userA and 1 for userB
        Ticket::factory(2)->create(['user_id' => $userA->id]);
        Ticket::factory(1)->create(['user_id' => $userB->id]);

        $response = $this->actingAs($userA)->getJson(route('api.my-tickets'));
        $response->assertStatus(200);

        $tickets = $response->json('tickets');
        $this->assertCount(2, $tickets);

        // Verify none belong to userB
        foreach ($tickets as $ticket) {
            $this->assertEquals($userA->id, $ticket['user_id']);
        }
    }

    // ──────────────────────────────────────────────
    // BILLING & VAULT
    // ──────────────────────────────────────────────

    /** @test */
    public function perfil_muestra_historial_de_pagos_vacio_si_no_hay_ordenes(): void
    {
        // Profile page should load without error even if user has no orders
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertStatus(200);
    }

    /** @test */
    public function perfil_muestra_ordenes_del_usuario(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create();
        Order::factory()->create([
            'user_id'    => $user->id,
            'product_id' => $product->id,
            'status'     => 'completed',
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertStatus(200);
        // Page loads without error when orders exist
        $response->assertViewHas('payments');
    }

    /** @test */
    public function vault_muestra_productos_comprados(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['name' => 'VaultProduct X']);
        Order::factory()->create([
            'user_id'    => $user->id,
            'product_id' => $product->id,
            'status'     => 'completed',
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertStatus(200);
        // Profile controller passes ownedProducts — page doesn't crash
        $response->assertViewHas('ownedProducts');
    }

    // ──────────────────────────────────────────────
    // AFFILIATE DATA
    // ──────────────────────────────────────────────

    /** @test */
    public function datos_de_afiliado_llegan_correctamente_a_la_vista(): void
    {
        // ProfileController passes 'affiliateSummary' to the view (compact())
        // AffiliateService::getSummary() returns array with these keys
        $user = $this->verifiedUser(['referral_code' => 'AFFTEST99']);

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertStatus(200);
        $response->assertViewHas('affiliateSummary');

        $summary = $response->viewData('affiliateSummary');
        $this->assertArrayHasKey('total_referrals', $summary);
        $this->assertArrayHasKey('total_earned', $summary);
        $this->assertArrayHasKey('referral_code', $summary);
        $this->assertArrayHasKey('referral_link', $summary);
    }
}
