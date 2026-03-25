<?php
namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdorTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function user_a_cannot_download_product_purchased_by_user_b(): void
    {
        $userA = User::factory()->create(['email_verified_at' => now()]);
        $userB = User::factory()->create(['email_verified_at' => now()]);
        $product = Product::factory()->create();

        // UserB has a completed order for this product
        $orderB = Order::factory()->create(['user_id' => $userB->id, 'status' => 'completed']);
        OrderItem::factory()->create(['order_id' => $orderB->id, 'product_id' => $product->id]);

        // UserA tries to download userB's product
        $response = $this->actingAs($userA)
            ->get(route('profile.download', $product));

        $response->assertStatus(403);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_download_route(): void
    {
        $product = Product::factory()->create();

        $response = $this->get(route('profile.download', $product));

        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function tickets_are_scoped_to_authenticated_user(): void
    {
        $userA = User::factory()->create(['email_verified_at' => now()]);
        $userB = User::factory()->create(['email_verified_at' => now()]);

        // Create a ticket as userB
        $this->actingAs($userB)->postJson(route('support.store'), [
            'subject'  => 'UserB ticket',
            'message'  => 'This is a message from user B that is long enough.',
            'priority' => 'low',
        ]);

        // UserA requests their own tickets — must not see userB's ticket
        $response = $this->actingAs($userA)->get(route('profile.edit'));

        $response->assertOk();
        $response->assertDontSee('UserB ticket');
    }
}
