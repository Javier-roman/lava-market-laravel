<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayloadProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    /** @test */
    public function ticket_with_message_over_5000_chars_fails_validation(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Test',
            'message'  => str_repeat('a', 5001),
            'priority' => 'low',
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function ticket_with_subject_over_255_chars_fails_validation(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => str_repeat('a', 256),
            'message'  => 'Normal message that is long enough to pass validation.',
            'priority' => 'low',
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function cart_with_more_than_20_products_fails_validation(): void
    {
        $user = $this->verifiedUser();

        $cart = array_map(fn($i) => ['id' => $i], range(1, 21));

        $response = $this->actingAs($user)->postJson(route('checkout.intent'), [
            'cart' => $cart,
        ]);

        // Should fail validation (422) not crash
        $response->assertStatus(422);
    }

    /** @test */
    public function json_with_depth_exceeding_5_levels_returns_400(): void
    {
        // Build 6-level deep JSON
        $nested = ['l6' => 'value'];
        for ($i = 5; $i >= 1; $i--) {
            $nested = ["l{$i}" => $nested];
        }

        $response = $this->postJson('/api/licenses/validate', $nested);

        $response->assertStatus(400);
    }

    /** @test */
    public function json_with_4_levels_of_nesting_passes_depth_check(): void
    {
        $nested = ['l1' => ['l2' => ['l3' => ['l4' => 'value']]]];

        // This should NOT be blocked for depth (though it will fail validation)
        $response = $this->postJson('/api/licenses/validate', $nested);

        $this->assertNotEquals(400, $response->status());
    }
}
