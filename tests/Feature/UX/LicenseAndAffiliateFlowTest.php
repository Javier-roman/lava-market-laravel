<?php

namespace Tests\Feature\UX;

use App\Models\AffiliateCommission;
use App\Models\License;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\Referral;
use App\Models\User;
use App\Services\LicenseService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BLOQUE 9 — LICENCIAS, ÓRDENES Y AFILIADOS END-TO-END
 *
 * Verifica flujos completos que involucran:
 * - Generación real de licencias al completar una orden
 * - Licencia visible en el vault del usuario
 * - Comisión de afiliado reflejada correctamente
 * - Admin paga comisión → cambia en el resumen del usuario
 */
class LicenseAndAffiliateFlowTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attrs));
    }

    // ══════════════════════════════════════════════════════════════
    // LICENCIAS — Generación y visibilidad en vault
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function completar_orden_genera_license_key_con_formato_correcto(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['price' => 49.99]);

        $order     = Order::factory()->pending()->create(['user_id' => $user->id]);
        $orderItem = OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'unit_price' => 49.99,
        ]);

        $service = new LicenseService();
        $license = $service->generateForOrderItem($orderItem);

        $this->assertMatchesRegularExpression(
            '/^LAVA-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/',
            $license->license_key,
            'La license_key debe tener formato LAVA-XXXX-XXXX-XXXX'
        );

        $this->assertDatabaseHas('licenses', [
            'order_item_id' => $orderItem->id,
            'license_key'   => $license->license_key,
        ]);
    }

    /** @test */
    public function dos_ordenes_completadas_tienen_license_keys_diferentes(): void
    {
        $user     = $this->verifiedUser();
        $product  = Product::factory()->create();
        $user2    = $this->verifiedUser(['email' => 'user2@lava.core']);
        $product2 = Product::factory()->create();

        $order1     = Order::factory()->pending()->create(['user_id' => $user->id]);
        $orderItem1 = OrderItem::factory()->create([
            'order_id'   => $order1->id,
            'product_id' => $product->id,
        ]);

        $order2     = Order::factory()->pending()->create(['user_id' => $user2->id]);
        $orderItem2 = OrderItem::factory()->create([
            'order_id'   => $order2->id,
            'product_id' => $product2->id,
        ]);

        $service  = new LicenseService();
        $license1 = $service->generateForOrderItem($orderItem1);
        $license2 = $service->generateForOrderItem($orderItem2);

        $this->assertNotEquals($license1->license_key, $license2->license_key,
            'Cada orden debe tener una license_key única');
    }

    /** @test */
    public function license_service_validate_devuelve_valid_true_para_licencia_real(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['name' => 'Módulo Validado']);

        License::factory()->create([
            'user_id'     => $user->id,
            'product_id'  => $product->id,
            'license_key' => 'LAVA-A1B2-C3D4-E5F6',
            'status'      => 'active',
            'activated_at' => now(),
        ]);

        $service = new LicenseService();
        $result  = $service->validate('LAVA-A1B2-C3D4-E5F6');

        $this->assertTrue($result['valid']);
        $this->assertEquals('Módulo Validado', $result['product']);
        $this->assertEquals($user->email, $result['user']);
    }

    /** @test */
    public function license_service_validate_devuelve_valid_false_para_licencia_inexistente(): void
    {
        $service = new LicenseService();
        $result  = $service->validate('LAVA-FAKE-FAKE-FAKE');

        $this->assertFalse($result['valid']);
        $this->assertEquals('LICENSE_NOT_FOUND', $result['reason']);
    }

    /** @test */
    public function vault_muestra_license_key_cuando_orden_esta_completada(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['name' => 'ProductoConLicencia']);

        $order     = Order::factory()->create(['user_id' => $user->id, 'status' => 'completed']);
        $orderItem = OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
        ]);
        License::factory()->create([
            'order_item_id' => $orderItem->id,
            'user_id'       => $user->id,
            'product_id'    => $product->id,
            'license_key'   => 'LAVA-TEST-1234-ABCD',
            'status'        => 'active',
            'activated_at'  => now(),
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('LAVA-TEST-1234-ABCD');
        $response->assertSee('LICENSE_KEY');
    }

    /** @test */
    public function vault_muestra_pending_si_orden_no_tiene_license_key(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create();

        $order     = Order::factory()->create(['user_id' => $user->id, 'status' => 'completed']);
        OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
        ]);
        // No License record created — still pending

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('LICENSE_PENDING_GENERATION');
    }

    /** @test */
    public function vault_muestra_fecha_de_activacion_de_licencia(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create();
        $fecha   = now()->setDate(2026, 3, 21);

        $order     = Order::factory()->create(['user_id' => $user->id, 'status' => 'completed']);
        $orderItem = OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
        ]);
        License::factory()->create([
            'order_item_id' => $orderItem->id,
            'user_id'       => $user->id,
            'product_id'    => $product->id,
            'license_key'   => 'LAVA-DATE-TEST-0001',
            'status'        => 'active',
            'activated_at'  => $fecha,
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('ACTIVATED');
        $response->assertSee('2026.03.21');
    }

    // ══════════════════════════════════════════════════════════════
    // AFILIADOS — Flujo completo de comisión
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function completar_orden_de_usuario_referido_genera_comision(): void
    {
        $referrer = $this->verifiedUser(['referral_code' => 'REFGEN01']);
        $referred = $this->verifiedUser(['email' => 'comprador2@lava.core']);
        $product  = Product::factory()->create(['price' => 100]);

        Referral::factory()->create([
            'referrer_id'        => $referrer->id,
            'referred_id'        => $referred->id,
            'referral_code_used' => 'REFGEN01',
        ]);

        $order     = Order::factory()->pending()->create(['user_id' => $referred->id]);
        $orderItem = OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'unit_price' => 100,
        ]);
        PaymentTransaction::create([
            'order_id'           => $order->id,
            'gateway'            => 'stripe',
            'gateway_payment_id' => 'pi_test_commission_001',
            'gateway_status'     => 'pending',
            'amount'             => 100,
            'currency'           => 'EUR',
        ]);

        $service = new OrderService();
        $service->completeOrdersByIntent('pi_test_commission_001');

        // Commission should be created with referral_id linking to the Referral record
        $referral = Referral::where('referrer_id', $referrer->id)
            ->where('referred_id', $referred->id)
            ->first();

        $this->assertDatabaseHas('affiliate_commissions', [
            'referral_id'   => $referral->id,
            'order_item_id' => $orderItem->id,
            'status'        => 'pending',
        ]);
    }

    /** @test */
    public function comision_pagada_por_admin_cambia_status_a_paid(): void
    {
        $admin    = User::factory()->create(['email_verified_at' => now()]);
        $role     = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);
        $admin->roles()->attach($role->id, ['granted_by_id' => null, 'granted_at' => now()]);

        $referrer = $this->verifiedUser(['referral_code' => 'REFPAY01']);
        $referred = $this->verifiedUser(['email' => 'buyer2@lava.core']);
        $product  = Product::factory()->create(['price' => 50]);

        $referral = Referral::factory()->create([
            'referrer_id'        => $referrer->id,
            'referred_id'        => $referred->id,
            'referral_code_used' => 'REFPAY01',
        ]);

        $order     = Order::factory()->create(['user_id' => $referred->id, 'status' => 'completed', 'total' => 50]);
        $orderItem = OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'unit_price' => 50,
        ]);

        $commission = AffiliateCommission::create([
            'referral_id'           => $referral->id,
            'order_item_id'         => $orderItem->id,
            'order_amount_snapshot' => 50,
            'commission_rate'       => 10,
            'commission_amount'     => 5,
            'status'                => 'pending',
        ]);

        $this->actingAs($admin)->post(
            route('admin.commissions.pay', $commission->id)
        );

        $commission->refresh();
        $this->assertEquals('paid', $commission->status);
        $this->assertNotNull($commission->paid_at);
    }

    /** @test */
    public function comision_pagada_reduce_pending_amount_en_resumen_afiliado(): void
    {
        $referrer = $this->verifiedUser(['referral_code' => 'REFREDUCE1']);
        $referred = $this->verifiedUser(['email' => 'buyer3@lava.core']);
        $product  = Product::factory()->create(['price' => 100]);

        $referral = Referral::factory()->create([
            'referrer_id'        => $referrer->id,
            'referred_id'        => $referred->id,
            'referral_code_used' => 'REFREDUCE1',
        ]);

        $order     = Order::factory()->create(['user_id' => $referred->id, 'status' => 'completed', 'total' => 100]);
        $orderItem = OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'unit_price' => 100,
        ]);

        // Comisión pagada (no pending)
        AffiliateCommission::create([
            'referral_id'           => $referral->id,
            'order_item_id'         => $orderItem->id,
            'order_amount_snapshot' => 100,
            'commission_rate'       => 10,
            'commission_amount'     => 10,
            'status'                => 'paid',
            'paid_at'               => now(),
        ]);

        $response = $this->actingAs($referrer)->get(route('profile.edit'));
        $summary  = $response->viewData('affiliateSummary');

        // La comisión pagada no cuenta en pending_amount
        $this->assertEquals(0.0, $summary['pending_amount']);
        $this->assertEquals(10.0, $summary['total_paid']);
    }

    /** @test */
    public function completar_orden_de_usuario_no_referido_no_genera_comision(): void
    {
        $user    = $this->verifiedUser(); // sin Referral record
        $product = Product::factory()->create(['price' => 100]);

        $order     = Order::factory()->pending()->create(['user_id' => $user->id]);
        OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'unit_price' => 100,
        ]);
        PaymentTransaction::create([
            'order_id'           => $order->id,
            'gateway'            => 'stripe',
            'gateway_payment_id' => 'pi_test_no_commission',
            'gateway_status'     => 'pending',
            'amount'             => 100,
            'currency'           => 'EUR',
        ]);

        $service = new OrderService();
        $service->completeOrdersByIntent('pi_test_no_commission');

        $this->assertDatabaseCount('affiliate_commissions', 0);
    }
}
