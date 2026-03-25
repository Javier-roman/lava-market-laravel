<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_HONEYPOT_TESTS
 *
 * Verifica el middleware HoneypotProtection:
 * - Requests normales pasan a través
 * - Requests con campos honeypot rellenos son bloqueados silenciosamente
 * - Requests enviados demasiado rápido son bloqueados
 */
class HoneypotTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────────────────────
    // GRUPO 1: PASA SIN BLOQUEO
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function normal_login_submit_without_honeypot_fields_passes_through(): void
    {
        // Simulate form loaded 5 seconds ago so the time check passes
        $response = $this->withSession(['_form_loaded_at' => time() - 5])
            ->post('/login', [
                'email'    => 'test@example.com',
                'password' => 'wrongpassword',
            ]);

        // Should not be blocked by honeypot — gets normal response (not 200 empty body from honeypot)
        // A failed login returns a redirect back with errors
        $this->assertNotEquals('', $response->getContent() === '' && $response->getStatusCode() === 200 ? '' : 'not_empty');
        // The key assertion: activity_logs should NOT have 'bot_detected' event
        $this->assertDatabaseMissing('activity_logs', ['event' => 'bot_detected']);
    }

    // ──────────────────────────────────────────────────────────────
    // GRUPO 2: BLOQUEADO POR CAMPO HONEYPOT
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function login_with_website_field_filled_is_blocked_and_logged(): void
    {
        $response = $this->withSession(['_form_loaded_at' => time() - 5])
            ->post('/login', [
                'email'    => 'bot@example.com',
                'password' => 'password',
                'website'  => 'http://spam.com',
            ]);

        // Silent OK — empty 200 response
        $response->assertStatus(200);
        $this->assertEquals('', $response->getContent());

        // bot_detected must be logged
        $this->assertDatabaseHas('activity_logs', ['event' => 'bot_detected']);
    }

    /** @test */
    public function login_with_company_field_filled_is_blocked_and_logged(): void
    {
        $response = $this->withSession(['_form_loaded_at' => time() - 5])
            ->post('/login', [
                'email'    => 'bot@example.com',
                'password' => 'password',
                'company'  => 'BotCorp',
            ]);

        $response->assertStatus(200);
        $this->assertEquals('', $response->getContent());

        $this->assertDatabaseHas('activity_logs', ['event' => 'bot_detected']);
    }

    // ──────────────────────────────────────────────────────────────
    // GRUPO 3: BLOQUEADO POR ENVÍO DEMASIADO RÁPIDO
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function login_submitted_too_fast_is_blocked_and_logged(): void
    {
        // _form_loaded_at set to right now (0 seconds ago = less than 2 seconds)
        $response = $this->withSession(['_form_loaded_at' => time()])
            ->post('/login', [
                'email'    => 'bot@example.com',
                'password' => 'password',
            ]);

        $response->assertStatus(200);
        $this->assertEquals('', $response->getContent());

        $this->assertDatabaseHas('activity_logs', ['event' => 'bot_detected']);
    }
}
