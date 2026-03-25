<?php

namespace App\Services;

use App\Mail\OrderInvoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * LAVA_ORDER_SERVICE — Gestión centralizada del ciclo de vida de órdenes.
 */
class OrderService
{
    /**
     * Crea una orden pendiente con sus ítems y PaymentTransaction vinculada.
     *
     * @param  User   $user
     * @param  array  $productIds
     * @param  string $paymentIntentId
     * @return Order|null  null si todos los productos ya están comprados
     */
    public function createPendingOrder(User $user, array $productIds, string $paymentIntentId): ?Order
    {
        return DB::transaction(function () use ($user, $productIds, $paymentIntentId) {
            // Si ya existe una transacción para este intent, reutilizamos la orden
            $existing = PaymentTransaction::where('gateway_payment_id', $paymentIntentId)
                ->with('order')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing->order;
            }

            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');
            if ($products->isEmpty()) {
                return null;
            }

            $subtotal = $products->sum('price');
            $total    = $subtotal;

            $order = Order::create([
                'user_id'  => $user->id,
                'status'   => 'pending',
                'currency' => 'EUR',
                'subtotal' => $subtotal,
                'total'    => $total,
            ]);

            foreach ($products as $product) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $product->id,
                    'unit_price' => $product->price,
                    'quantity'   => 1,
                ]);
            }

            PaymentTransaction::create([
                'order_id'           => $order->id,
                'gateway'            => 'stripe',
                'gateway_payment_id' => $paymentIntentId,
                'gateway_status'     => 'pending',
                'amount'             => $total,
                'currency'           => 'EUR',
            ]);

            Log::info("NEXUS_ORDER: Orden #{$order->id} pendiente creada para intent [{$paymentIntentId}] — user #{$user->id}");

            return $order;
        });
    }

    /**
     * Completa la orden asociada a un PaymentIntent exitoso.
     * Llamado EXCLUSIVAMENTE desde el webhook de Stripe.
     */
    public function completeOrdersByIntent(string $paymentIntentId): void
    {
        $transaction = PaymentTransaction::where('gateway_payment_id', $paymentIntentId)
            ->where('gateway_status', 'pending')
            ->with(['order.orderItems', 'order.user'])
            ->first();

        if (! $transaction) {
            Log::warning("NEXUS_WEBHOOK: No hay transacción pendiente para intent [{$paymentIntentId}]");
            return;
        }

        $order = $transaction->order;

        if ($order->status !== 'pending') {
            Log::warning("NEXUS_WEBHOOK: Orden #{$order->id} ya está en estado [{$order->status}]");
            return;
        }

        $transaction->update([
            'gateway_status' => 'succeeded',
            'paid_at'        => now(),
        ]);

        $order->update(['status' => 'completed']);

        $licenseService   = new LicenseService();
        $affiliateService = new AffiliateService();

        foreach ($order->orderItems as $item) {
            $licenseService->generateForOrderItem($item);
            $affiliateService->processCommission($item);
        }

        $this->dispatchInvoice($order);

        ActivityLogService::log(
            $order->user_id,
            'order_completed',
            "Orden #{$order->id} completada — {$order->total}€"
        );

        Log::info("NEXUS_WEBHOOK: Orden #{$order->id} completada para intent [{$paymentIntentId}]");
    }

    /**
     * Marca como fallida la orden pendiente de un PaymentIntent rechazado.
     */
    public function failOrdersByIntent(string $paymentIntentId): void
    {
        $transaction = PaymentTransaction::where('gateway_payment_id', $paymentIntentId)
            ->where('gateway_status', 'pending')
            ->with('order')
            ->first();

        if (! $transaction) {
            Log::warning("NEXUS_WEBHOOK: No hay transacción pendiente para intent [{$paymentIntentId}]");
            return;
        }

        $transaction->update([
            'gateway_status' => 'failed',
            'failed_at'      => now(),
        ]);

        $transaction->order->update(['status' => 'failed']);

        Log::warning("NEXUS_WEBHOOK: Orden #{$transaction->order_id} marcada como fallida para intent [{$paymentIntentId}]");
    }

    private function dispatchInvoice(Order $order): void
    {
        try {
            Mail::to($order->user->email)->queue(new OrderInvoice($order));
            Log::info("NEXUS_INVOICE: Factura encolada para orden #{$order->id}");
        } catch (\Throwable $e) {
            Log::error("NEXUS_INVOICE_FAIL: Orden #{$order->id} — {$e->getMessage()}");
        }
    }
}
