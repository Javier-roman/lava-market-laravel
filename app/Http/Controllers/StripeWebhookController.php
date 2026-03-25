<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

/**
 * LAVA_STRIPE_WEBHOOK_CONTROLLER
 *
 * Único punto de entrada para eventos de Stripe.
 * Verifica la firma criptográfica antes de procesar cualquier evento.
 *
 * Para testing local con Stripe CLI:
 *   stripe listen --forward-to localhost:8000/stripe/webhook
 *   stripe trigger payment_intent.succeeded
 */
class StripeWebhookController extends Controller
{
    private OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Recibe y procesa eventos del webhook de Stripe.
     */
    public function handle(Request $request): Response
    {
        $payload    = $request->getContent();
        $sigHeader  = $request->header('Stripe-Signature', '');
        $secret     = config('services.stripe.webhook_secret');

        // 1. Verificar firma criptográfica de Stripe
        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (UnexpectedValueException $e) {
            Log::warning("NEXUS_WEBHOOK: Payload inválido — {$e->getMessage()}");
            return response('INVALID_PAYLOAD', 400);
        } catch (SignatureVerificationException $e) {
            Log::warning("NEXUS_WEBHOOK: Firma inválida — {$e->getMessage()}");
            return response('INVALID_SIGNATURE', 400);
        }

        Log::info("NEXUS_WEBHOOK: Evento recibido [{$event->type}] ID: {$event->id}");

        // 2. Enrutar al handler correspondiente
        $this->routeEvent($event);

        return response('WEBHOOK_PROCESSED_OK', 200);
    }

    /**
     * Enruta el evento al método correcto.
     * NOTA: No usar 'dispatch' — colisiona con Controller::dispatch() del padre.
     */
    private function routeEvent(Event $event): void
    {
        $object = $event->data->object;

        match ($event->type) {
            'payment_intent.succeeded'      => $this->onPaymentSucceeded($object),
            'payment_intent.payment_failed' => $this->onPaymentFailed($object),
            'payment_intent.canceled'       => $this->onPaymentCanceled($object),
            default => Log::info("NEXUS_WEBHOOK: Evento [{$event->type}] ignorado (no manejado)"),
        };
    }

    /**
     * ✅ Pago confirmado por Stripe → completar órdenes + enviar facturas.
     */
    private function onPaymentSucceeded(object $intent): void
    {
        $this->orderService->completeOrdersByIntent($intent->id);
    }

    /**
     * ❌ Pago rechazado → marcar órdenes como fallidas.
     */
    private function onPaymentFailed(object $intent): void
    {
        $this->orderService->failOrdersByIntent($intent->id);
    }

    /**
     * 🚫 Pago cancelado → marcar órdenes como fallidas.
     */
    private function onPaymentCanceled(object $intent): void
    {
        $this->orderService->failOrdersByIntent($intent->id);
    }
}
