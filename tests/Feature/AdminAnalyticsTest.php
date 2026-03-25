<?php

namespace Tests\Feature;

use App\Models\AffiliateCommission;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_ADMIN_ANALYTICS_TESTS
 *
 * Comprueba el dashboard de administrador con analíticas y comisiones.
 */
class AdminAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $role = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);
        $user->roles()->attach($role->id, ['granted_by_id' => null, 'granted_at' => now()]);
        return $user;
    }

    // ──────────────────────────────────────────────────────────────
    // DASHBOARD CON ANALYTICS
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function dashboard_carga_correctamente_con_nuevas_analytics(): void
    {
        // Preparar datos de contexto
        User::factory(3)->create();
        Order::factory(2)->create(['status' => 'completed']);

        $response = $this->actingAs($this->admin())
                         ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSeeText('LAVA_CORE_GOD_PANEL');
    }

    /** @test */
    public function dashboard_pasa_kpis_a_la_vista(): void
    {
        $response = $this->actingAs($this->admin())
                         ->get(route('admin.dashboard'));

        $response->assertOk();
        // Los KPIs se pasan como variable $kpis a la vista
        $response->assertViewHas('kpis');
    }

    /** @test */
    public function dashboard_pasa_revenue_data_a_la_vista(): void
    {
        $response = $this->actingAs($this->admin())
                         ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('revenueData');
    }

    /** @test */
    public function dashboard_pasa_top_products_a_la_vista(): void
    {
        $response = $this->actingAs($this->admin())
                         ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('topProducts');
    }

    /** @test */
    public function dashboard_pasa_pending_commissions_a_la_vista(): void
    {
        $response = $this->actingAs($this->admin())
                         ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('pendingCommissions');
    }

    // ──────────────────────────────────────────────────────────────
    // PAY COMMISSION
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function pay_commission_marca_comision_como_pagada(): void
    {
        $referrer  = User::factory()->create();
        $referred  = User::factory()->create();
        $referral  = \App\Models\Referral::factory()->create(['referrer_id' => $referrer->id, 'referred_id' => $referred->id]);
        $order     = Order::factory()->create(['user_id' => $referred->id, 'status' => 'completed', 'total' => 100.00]);
        $orderItem = \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'unit_price' => 100.00]);

        $commission = AffiliateCommission::create([
            'referral_id'           => $referral->id,
            'order_item_id'         => $orderItem->id,
            'order_amount_snapshot' => 100.00,
            'commission_rate'       => 10.0,
            'commission_amount'     => 10.00,
            'status'                => 'pending',
        ]);

        $this->actingAs($this->admin())
             ->post(route('admin.commissions.pay', $commission->id))
             ->assertRedirect();

        $this->assertDatabaseHas('affiliate_commissions', [
            'id'     => $commission->id,
            'status' => 'paid',
        ]);
    }

    /** @test */
    public function pay_commission_registra_la_fecha_de_pago(): void
    {
        $referrer  = User::factory()->create();
        $referred  = User::factory()->create();
        $referral  = \App\Models\Referral::factory()->create(['referrer_id' => $referrer->id, 'referred_id' => $referred->id]);
        $order     = Order::factory()->create(['user_id' => $referred->id, 'status' => 'completed', 'total' => 100.00]);
        $orderItem = \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'unit_price' => 100.00]);

        $commission = AffiliateCommission::create([
            'referral_id'           => $referral->id,
            'order_item_id'         => $orderItem->id,
            'order_amount_snapshot' => 100.00,
            'commission_rate'       => 10.0,
            'commission_amount'     => 10.00,
            'status'                => 'pending',
        ]);

        $this->actingAs($this->admin())
             ->post(route('admin.commissions.pay', $commission->id));

        $commission->refresh();
        $this->assertNotNull($commission->paid_at);
    }

    /** @test */
    public function usuario_normal_no_puede_pagar_comisiones(): void
    {
        $referrer  = User::factory()->create();
        $referred  = User::factory()->create();
        $referral  = \App\Models\Referral::factory()->create(['referrer_id' => $referrer->id, 'referred_id' => $referred->id]);
        $order     = Order::factory()->create(['user_id' => $referred->id, 'status' => 'completed', 'total' => 100.00]);
        $orderItem = \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'unit_price' => 100.00]);

        $commission = AffiliateCommission::create([
            'referral_id'           => $referral->id,
            'order_item_id'         => $orderItem->id,
            'order_amount_snapshot' => 100.00,
            'commission_rate'       => 10.0,
            'commission_amount'     => 10.00,
            'status'                => 'pending',
        ]);

        $regularUser = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($regularUser)
             ->post(route('admin.commissions.pay', $commission->id))
             ->assertForbidden();

        $this->assertDatabaseHas('affiliate_commissions', [
            'id'     => $commission->id,
            'status' => 'pending',
        ]);
    }
}
