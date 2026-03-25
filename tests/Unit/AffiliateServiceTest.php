<?php

namespace Tests\Unit;

use App\Models\AffiliateCommission;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Referral;
use App\Models\User;
use App\Services\AffiliateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_AFFILIATE_SERVICE_TESTS
 *
 * Tests unitarios del AffiliateService.
 * Comprueba generación de códigos, tracking de referidos y comisiones.
 */
class AffiliateServiceTest extends TestCase
{
    use RefreshDatabase;

    private AffiliateService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AffiliateService();
    }

    // ──────────────────────────────────────────────────────────────
    // GENERATE REFERRAL CODE
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function generate_referral_code_crea_codigo_unico_por_usuario(): void
    {
        $user = User::factory()->create(['name' => 'Alice Smith']);

        $code = $this->service->generateReferralCode($user);

        $this->assertNotEmpty($code);
        $this->assertDatabaseHas('users', [
            'id'            => $user->id,
            'referral_code' => $code,
        ]);
    }

    /** @test */
    public function generate_referral_code_dos_usuarios_tienen_codigos_distintos(): void
    {
        $user1 = User::factory()->create(['name' => 'Alice']);
        $user2 = User::factory()->create(['name' => 'Bob']);

        $code1 = $this->service->generateReferralCode($user1);
        $code2 = $this->service->generateReferralCode($user2);

        $this->assertNotEquals($code1, $code2);
    }

    /** @test */
    public function generate_referral_code_usa_prefijo_del_nombre(): void
    {
        $user = User::factory()->create(['name' => 'Carlos Perez']);

        $code = $this->service->generateReferralCode($user);

        // El prefijo debe ser las 3 primeras letras del nombre en mayúsculas
        $this->assertStringStartsWith('CAR', $code);
    }

    // ──────────────────────────────────────────────────────────────
    // TRACK REFERRAL
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function track_referral_crea_referral_record_correctamente(): void
    {
        $referrer = User::factory()->create(['referral_code' => 'REF12345']);
        $newUser  = User::factory()->create();

        $this->service->trackReferral($newUser, 'REF12345');

        $this->assertDatabaseHas('referrals', [
            'referrer_id'        => $referrer->id,
            'referred_id'        => $newUser->id,
            'referral_code_used' => 'REF12345',
        ]);
    }

    /** @test */
    public function track_referral_ignora_codigo_invalido(): void
    {
        $newUser = User::factory()->create();

        $this->service->trackReferral($newUser, 'CODIGO_INEXISTENTE');

        $this->assertDatabaseCount('referrals', 0);
    }

    /** @test */
    public function track_referral_impide_auto_referido(): void
    {
        $user = User::factory()->create(['referral_code' => 'SELF123']);

        $this->service->trackReferral($user, 'SELF123');

        // El usuario no debe estar referido por sí mismo
        $this->assertDatabaseMissing('referrals', [
            'referrer_id' => $user->id,
            'referred_id' => $user->id,
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // PROCESS COMMISSION
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function process_commission_crea_comision_del_10_porciento_cuando_referido_compra(): void
    {
        $referrer = User::factory()->create();
        $buyer    = User::factory()->create();
        $referral = Referral::factory()->create(['referrer_id' => $referrer->id, 'referred_id' => $buyer->id]);

        $order     = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'completed', 'total' => 100.00]);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'unit_price' => 100.00]);

        $this->service->processCommission($orderItem);

        $this->assertDatabaseHas('affiliate_commissions', [
            'referral_id'           => $referral->id,
            'order_item_id'         => $orderItem->id,
            'commission_amount'     => 10.00,
            'commission_rate'       => 10.0,
            'status'                => 'pending',
        ]);
    }

    /** @test */
    public function process_commission_no_crea_comision_si_usuario_no_fue_referido(): void
    {
        $buyer     = User::factory()->create(); // sin Referral record
        $order     = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'completed', 'total' => 100.00]);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'unit_price' => 100.00]);

        $this->service->processCommission($orderItem);

        $this->assertDatabaseCount('affiliate_commissions', 0);
    }

    /** @test */
    public function process_commission_no_crea_comision_duplicada_para_mismo_order_item(): void
    {
        $referrer = User::factory()->create();
        $buyer    = User::factory()->create();
        Referral::factory()->create(['referrer_id' => $referrer->id, 'referred_id' => $buyer->id]);

        $order     = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'completed', 'total' => 100.00]);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'unit_price' => 100.00]);

        $this->service->processCommission($orderItem);
        $this->service->processCommission($orderItem); // Segunda llamada

        $this->assertDatabaseCount('affiliate_commissions', 1);
    }

    /** @test */
    public function process_commission_calcula_correctamente_el_10_porciento(): void
    {
        $referrer = User::factory()->create();
        $buyer    = User::factory()->create();
        Referral::factory()->create(['referrer_id' => $referrer->id, 'referred_id' => $buyer->id]);

        $order     = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'completed', 'total' => 49.99]);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'unit_price' => 49.99]);

        $this->service->processCommission($orderItem);

        $commission = AffiliateCommission::first();
        $this->assertEquals(5.00, $commission->commission_amount); // 10% de 49.99 = 4.999 → round = 5.00
    }

    // ══════════════════════════════════════════════════════════════
    // getSummary() — límite de memoria
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function get_summary_con_muchas_comisiones_devuelve_maximo_50(): void
    {
        $referrer = User::factory()->create(['referral_code' => 'REF001']);
        $product  = Product::factory()->create(['price' => 10.00]);

        // Create 60 commissions with known amounts: 50 pending (10€) + 10 paid (5€)
        for ($i = 0; $i < 50; $i++) {
            $buyer    = User::factory()->create();
            $referral = Referral::factory()->create(['referrer_id' => $referrer->id, 'referred_id' => $buyer->id]);
            $order    = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'completed', 'total' => 10.00]);
            $item     = OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'unit_price' => 10.00]);
            AffiliateCommission::create([
                'referral_id'           => $referral->id,
                'order_item_id'         => $item->id,
                'order_amount_snapshot' => 10.00,
                'commission_rate'       => 0.10,
                'commission_amount'     => 1.00,
                'status'                => 'pending',
            ]);
        }

        for ($i = 0; $i < 10; $i++) {
            $buyer    = User::factory()->create();
            $referral = Referral::factory()->create(['referrer_id' => $referrer->id, 'referred_id' => $buyer->id]);
            $order    = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'completed', 'total' => 5.00]);
            $item     = OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'unit_price' => 5.00]);
            AffiliateCommission::create([
                'referral_id'           => $referral->id,
                'order_item_id'         => $item->id,
                'order_amount_snapshot' => 5.00,
                'commission_rate'       => 0.10,
                'commission_amount'     => 0.50,
                'status'                => 'paid',
            ]);
        }

        $service = new AffiliateService();
        $summary = $service->getSummary($referrer);

        // commissions collection must be capped at 50
        $this->assertLessThanOrEqual(50, $summary['commissions']->count());

        // Totals must cover ALL 60 commissions, computed from DB
        $this->assertEquals(50.00, round($summary['pending_amount'], 2),
            'pending_amount debe sumar las 50 comisiones pending (1€ cada una)');
        $this->assertEquals(5.00, round($summary['total_paid'], 2),
            'total_paid debe sumar las 10 comisiones paid (0.50€ cada una)');
    }
}
