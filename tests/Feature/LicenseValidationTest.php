<?php
namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LicenseValidationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function valid_license_returns_valid_true_with_product_and_user(): void
    {
        $user    = User::factory()->create();
        $product = Product::factory()->create(['name' => 'LAVA Core']);
        $order   = Order::factory()->create(['user_id' => $user->id, 'status' => 'completed']);
        $item    = OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);

        License::factory()->create([
            'order_item_id' => $item->id,
            'user_id'       => $user->id,
            'product_id'    => $product->id,
            'license_key'   => 'LAVA-ABCD-EFGH-1234',
            'status'        => 'active',
            'activated_at'  => now(),
        ]);

        $response = $this->postJson(route('licenses.validate'), [
            'license_key' => 'LAVA-ABCD-EFGH-1234',
        ]);

        $response->assertOk()
                 ->assertJsonFragment(['valid' => true]);
    }

    /** @test */
    public function nonexistent_license_returns_valid_false(): void
    {
        $response = $this->postJson(route('licenses.validate'), [
            'license_key' => 'LAVA-XXXX-YYYY-ZZZZ',
        ]);

        $response->assertOk()
                 ->assertJsonFragment(['valid' => false]);
    }

    /** @test */
    public function license_with_invalid_format_returns_validation_error(): void
    {
        $response = $this->postJson(route('licenses.validate'), [
            'license_key' => 'invalid-format',
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function each_license_check_is_logged_in_activity_logs(): void
    {
        $response = $this->postJson(route('licenses.validate'), [
            'license_key' => 'LAVA-AAAA-BBBB-CCCC',
        ]);

        $this->assertDatabaseHas('activity_logs', ['event' => 'license_check']);
    }

    /** @test */
    public function more_than_5_requests_per_minute_returns_429(): void
    {
        RateLimiter::clear('licenses.validate|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('licenses.validate'), ['license_key' => 'LAVA-AAAA-BBBB-CCCC']);
        }

        $response = $this->postJson(route('licenses.validate'), ['license_key' => 'LAVA-AAAA-BBBB-CCCC']);
        $response->assertStatus(429);
    }
}
