<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_CHECKOUT_TESTS
 *
 * Comprueba la seguridad crítica del flujo de pagos:
 * - El bypass gratuito es IMPOSIBLE
 * - Solo usuarios verificados pueden comprar
 * - Productos ya comprados no se duplican
 * - El webhook completa órdenes correctamente
 */
class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    // ──────────────────────────────────────────────────────────────
    // SEGURIDAD CRÍTICA: El bypass gratuito debe ser IMPOSIBLE
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function acceso_directo_a_success_no_crea_ordenes(): void
    {
        $user = $this->verifiedUser();

        // Esto era el bypass gratuito antes del sprint de seguridad
        // Ahora esta ruta solo muestra la vista, no crea órdenes
        $this->actingAs($user)
             ->get('/payment/success')
             ->assertOk();

        // No debe haber creado ninguna orden
        $this->assertDatabaseCount('orders', 0);
    }

    /** @test */
    public function usuario_no_verificado_no_puede_crear_intent(): void
    {
        $user    = User::factory()->unverified()->create();
        $product = Product::factory()->create();

        // postJson() añade Accept: application/json.
        // El middleware 'verified' devuelve 403 en lugar de redirect para requests JSON.
        $this->actingAs($user)
             ->postJson('/checkout/create-intent', [
                 'cart' => [['id' => $product->id]],
             ])
             ->assertStatus(403);
    }

    /** @test */
    public function invitado_no_puede_crear_intent_de_pago(): void
    {
        $product = Product::factory()->create();

        $this->postJson('/checkout/create-intent', [
            'cart' => [['id' => $product->id]],
        ])->assertUnauthorized();

        $this->assertDatabaseCount('orders', 0);
    }

    /** @test */
    public function no_se_puede_comprar_producto_inexistente(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)
             ->postJson('/checkout/create-intent', [
                 'cart' => [['id' => 99999]],
             ])
             ->assertJsonValidationErrors('cart.0.id');
    }

    // ──────────────────────────────────────────────────────────────
    // ORDER SERVICE
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function order_service_crea_ordenes_pending_correctamente(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['price' => 49.99]);
        $service = new OrderService();

        $order = $service->createPendingOrder(
            $user,
            [$product->id],
            'pi_test_fake123'
        );

        $this->assertNotNull($order);
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'status'  => 'pending',
            'total'   => 49.99,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'unit_price' => 49.99,
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'order_id'           => $order->id,
            'gateway_payment_id' => 'pi_test_fake123',
        ]);
    }

    /** @test */
    public function order_service_no_crea_orden_con_producto_inexistente(): void
    {
        $user    = $this->verifiedUser();
        $service = new OrderService();

        // Attempt to create an order for a product that doesn't exist
        $order = $service->createPendingOrder(
            $user,
            [99999], // Non-existent product ID
            'pi_test_noexiste'
        );

        // Should return null when no valid products are found
        $this->assertNull($order);
        $this->assertDatabaseCount('orders', 0);
    }

    /** @test */
    public function order_service_completa_ordenes_por_intent_id(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['price' => 19.99]);
        $service = new OrderService();

        $order = Order::factory()->pending()->create(['user_id' => $user->id, 'total' => 19.99]);
        \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);
        \App\Models\PaymentTransaction::create([
            'order_id'           => $order->id,
            'gateway'            => 'stripe',
            'gateway_payment_id' => 'pi_test_webhook123',
            'gateway_status'     => 'pending',
            'amount'             => 19.99,
            'currency'           => 'EUR',
        ]);

        $service->completeOrdersByIntent('pi_test_webhook123');

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'completed',
        ]);
    }

    /** @test */
    public function order_service_falla_ordenes_por_intent_id(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['price' => 19.99]);
        $service = new OrderService();

        $order = Order::factory()->pending()->create(['user_id' => $user->id, 'total' => 19.99]);
        \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);
        \App\Models\PaymentTransaction::create([
            'order_id'           => $order->id,
            'gateway'            => 'stripe',
            'gateway_payment_id' => 'pi_test_failed123',
            'gateway_status'     => 'pending',
            'amount'             => 19.99,
            'currency'           => 'EUR',
        ]);

        $service->failOrdersByIntent('pi_test_failed123');

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'failed',
        ]);
    }
}
