<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\Stripe;

/**
 * NEXUS_CHECKOUT_CONTROLLER
 *
 * Flujo de pago seguro con Stripe PaymentIntent.
 *
 * ARQUITECTURA (flujo completo):
 *   1. Frontend POST /checkout/create-intent  → Backend crea PaymentIntent + órdenes pending
 *   2. Frontend stripe.confirmCardPayment()   → Stripe cobra la tarjeta
 *   3. Stripe POST /stripe/webhook            → Backend verifica firma, completa órdenes
 *   4. Frontend redirige a /payment/success   → Vista de confirmación
 *
 * ⚠️  REGLA DE ORO: Las órdenes SOLO pasan a 'completed' vía webhook.
 *     Ningún parámetro GET/POST del cliente puede completar una orden directamente.
 */
class CheckoutController extends Controller
{
    private OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * PASO 1: Crea un PaymentIntent en Stripe y órdenes pending en la BD.
     *
     * El frontend envía el carrito; nosotros calculamos el precio real
     * desde la BD (nunca confiamos en los precios del cliente).
     */
    public function createIntent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cart'          => ['required', 'array', 'min:1', 'max:20'],
            'cart.*.id'     => ['required', 'integer', 'exists:products,id'],
        ]);

        $user      = Auth::user();
        $cartIds   = array_column($validated['cart'], 'id');

        // 1. Detectar productos ya adquiridos por este usuario
        $ownedIds = $user->licenses()
            ->where('status', 'active')
            ->pluck('product_id')
            ->toArray();

        $duplicates = array_values(array_intersect($cartIds, $ownedIds));

        if (! empty($duplicates)) {
            return response()->json([
                'error'     => 'DUPLICATE_ASSETS_DETECTED',
                'owned_ids' => $duplicates,
                'message'   => 'Uno o más módulos ya están en tu vault.',
            ], 422);
        }

        // 2. Calcular el total SERVER-SIDE (los precios del cliente son ignorados)
        $products   = Product::whereIn('id', $cartIds)->get()->keyBy('id');
        $totalCents = 0;

        foreach ($cartIds as $id) {
            if (! $products->has($id)) {
                return response()->json(['error' => "PRODUCT_{$id}_NOT_FOUND"], 422);
            }
            $totalCents += (int) round($products[$id]->price * 100);
        }

        if ($totalCents < 50) {
            return response()->json(['error' => 'AMOUNT_TOO_LOW_FOR_GATEWAY'], 422);
        }

        try {
            Stripe::setApiKey(config('services.stripe.secret'));

            // 3. Crear el PaymentIntent en Stripe
            $intent = PaymentIntent::create([
                'amount'      => $totalCents,
                'currency'    => 'eur',
                'description' => 'LAVA_MARKET — ' . implode(', ', $products->pluck('name')->toArray()),
                'metadata'    => [
                    'user_id'     => $user->id,
                    'user_email'  => $user->email,
                    'product_ids' => implode(',', $cartIds),
                ],
            ]);

            // 4. Crear orden pending asociada al PaymentIntent
            $this->orderService->createPendingOrder($user, $cartIds, $intent->id);

            Log::info("NEXUS_CHECKOUT: Intent [{$intent->id}] creado — user #{$user->id} — {$totalCents} cts.");

            return response()->json([
                'clientSecret' => $intent->client_secret,
                'intentId'     => $intent->id,
                'totalCents'   => $totalCents,
                'totalDisplay' => number_format($totalCents / 100, 2) . '€',
            ]);

        } catch (ApiErrorException $e) {
            Log::error("STRIPE_API_ERROR: " . $e->getMessage());
            return response()->json([
                'error'   => 'PAYMENT_GATEWAY_FAILURE',
                'message' => 'Error de comunicación con el gateway. Intenta de nuevo.',
            ], 503);
        }
    }

    /**
     * PASO 4: Pantalla de éxito post-pago.
     *
     * Esta ruta SOLO muestra la vista. No crea órdenes.
     * Las órdenes se completan vía webhook asíncrono.
     */
    public function success(): \Illuminate\View\View
    {
        return view('nexus.payments.success');
    }
}
