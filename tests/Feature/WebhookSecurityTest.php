<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_WEBHOOK_SECURITY_TESTS
 *
 * Comprueba que el endpoint del webhook de Stripe
 * rechaza requests sin firma válida.
 */
class WebhookSecurityTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function webhook_rechaza_request_sin_firma_stripe(): void
    {
        $this->postJson('/stripe/webhook', ['type' => 'payment_intent.succeeded'])
             ->assertStatus(400);
    }

    /** @test */
    public function webhook_rechaza_firma_invalida(): void
    {
        $this->post('/stripe/webhook',
            ['type' => 'payment_intent.succeeded'],
            ['Stripe-Signature' => 'firma_falsa_invalida']
        )->assertStatus(400);
    }

    /** @test */
    public function webhook_es_accesible_sin_autenticacion(): void
    {
        // El webhook no requiere auth, pero sí firma.
        // Un 400 confirma que llega al controlador pero rechaza la firma.
        $response = $this->post('/stripe/webhook', [], [
            'Stripe-Signature' => 'invalida',
        ]);

        // No debe ser 401 (no autenticado) sino 400 (firma inválida)
        $this->assertNotEquals(401, $response->status());
        $this->assertEquals(400, $response->status());
    }
}
