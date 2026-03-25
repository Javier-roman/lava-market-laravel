<?php
namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Referral;
use App\Models\User;
use App\Services\AffiliateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AffiliateFraudTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function auto_referral_does_not_create_referral_record(): void
    {
        $user    = User::factory()->create(['referral_code' => 'TST-ABC123']);
        $service = app(AffiliateService::class);

        $service->trackReferral($user, 'TST-ABC123');

        $this->assertDatabaseMissing('referrals', [
            'referrer_id' => $user->id,
            'referred_id' => $user->id,
        ]);
    }

    /** @test */
    public function existing_referral_cannot_be_overwritten(): void
    {
        $original = User::factory()->create(['referral_code' => 'ORI-111111']);
        $other    = User::factory()->create(['referral_code' => 'OTH-222222']);
        $newUser  = User::factory()->create();
        $service  = app(AffiliateService::class);

        // Create existing referral
        Referral::factory()->create([
            'referrer_id'        => $original->id,
            'referred_id'        => $newUser->id,
            'referral_code_used' => 'ORI-111111',
        ]);

        // Attempt to change referral
        $service->trackReferral($newUser, 'OTH-222222');

        // Original referral must still be the only one
        $this->assertDatabaseCount('referrals', 1);
        $this->assertDatabaseHas('referrals', [
            'referrer_id' => $original->id,
            'referred_id' => $newUser->id,
        ]);
    }

    /** @test */
    public function commission_is_blocked_when_referrer_and_buyer_share_same_ip(): void
    {
        $referrer = User::factory()->create();
        $buyer    = User::factory()->create();
        $product  = Product::factory()->create(['price' => 50.00]);

        Referral::factory()->create(['referrer_id' => $referrer->id, 'referred_id' => $buyer->id]);

        $order     = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'completed']);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'unit_price' => 50.00]);

        $service = app(AffiliateService::class);

        // Both have the same last IP in activity_logs
        ActivityLog::create(['user_id' => $referrer->id, 'event' => 'login', 'ip_address' => '1.2.3.4']);
        ActivityLog::create(['user_id' => $buyer->id,    'event' => 'login', 'ip_address' => '1.2.3.4']);

        $service->processCommission($orderItem);

        // No commission created
        $this->assertDatabaseMissing('affiliate_commissions', ['order_item_id' => $orderItem->id]);
        // Fraud event logged
        $this->assertDatabaseHas('activity_logs', ['event' => 'affiliate_fraud_suspected']);
    }

    /** @test */
    public function commission_is_created_when_referrer_and_buyer_have_different_ips(): void
    {
        $referrer = User::factory()->create();
        $buyer    = User::factory()->create();
        $product  = Product::factory()->create(['price' => 50.00]);

        Referral::factory()->create(['referrer_id' => $referrer->id, 'referred_id' => $buyer->id]);

        $order     = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'completed']);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'unit_price' => 50.00]);

        $service = app(AffiliateService::class);

        ActivityLog::create(['user_id' => $referrer->id, 'event' => 'login', 'ip_address' => '1.1.1.1']);
        ActivityLog::create(['user_id' => $buyer->id,    'event' => 'login', 'ip_address' => '9.9.9.9']);

        $service->processCommission($orderItem);

        $this->assertDatabaseHas('affiliate_commissions', ['order_item_id' => $orderItem->id]);
    }
}
