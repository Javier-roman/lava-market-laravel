<?php
namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RaceConditionTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function creating_pending_order_twice_with_same_intent_creates_only_one_order(): void
    {
        $user    = User::factory()->create(['email_verified_at' => now()]);
        $product = Product::factory()->create(['price' => 10.00]);
        $service = app(OrderService::class);

        $productIds = [$product->id];

        $order1 = $service->createPendingOrder($user, $productIds, 'pi_test_123');
        $order2 = $service->createPendingOrder($user, $productIds, 'pi_test_123');

        // Second call should return the same order (idempotent via PaymentTransaction lookup)
        $this->assertNotNull($order1);
        $this->assertDatabaseCount('orders', 1);
    }

    /** @test */
    public function same_payment_intent_creates_only_one_order_on_second_call(): void
    {
        $user    = User::factory()->create(['email_verified_at' => now()]);
        $product = Product::factory()->create(['price' => 10.00]);
        $service = app(OrderService::class);

        // First call creates the order and PaymentTransaction
        $order1 = $service->createPendingOrder($user, [$product->id], 'pi_test_456');
        // Second call with same PI should return the same order (idempotent)
        $order2 = $service->createPendingOrder($user, [$product->id], 'pi_test_456');

        $this->assertNotNull($order1);
        $this->assertEquals($order1->id, $order2->id);
        $this->assertDatabaseCount('orders', 1);
    }

    /** @test */
    public function order_service_returns_null_for_nonexistent_product(): void
    {
        $user    = User::factory()->create(['email_verified_at' => now()]);
        $service = app(OrderService::class);

        $result = $service->createPendingOrder($user, [99999], 'pi_new_789');

        $this->assertNull($result);
        $this->assertDatabaseCount('orders', 0);
    }
}
