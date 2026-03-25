<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_ANALYTICS_SERVICE_TESTS
 *
 * Tests unitarios del AnalyticsService.
 * Comprueba que los KPIs contienen las claves esperadas y los cálculos son correctos.
 */
class AnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    private AnalyticsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AnalyticsService();
    }

    /** @test */
    public function kpis_retorna_claves_total_revenue_conversion_rate_total_users(): void
    {
        $kpis = $this->service->kpis();

        $this->assertArrayHasKey('total_revenue', $kpis);
        $this->assertArrayHasKey('conversion_rate', $kpis);
        $this->assertArrayHasKey('total_users', $kpis);
    }

    /** @test */
    public function kpis_retorna_todas_las_claves_requeridas(): void
    {
        $kpis = $this->service->kpis();

        $expectedKeys = [
            'total_revenue',
            'revenue_this_month',
            'revenue_growth',
            'total_orders',
            'sales_today',
            'total_users',
            'new_users_today',
            'conversion_rate',
            'pending_commissions',
            'total_referrals',
        ];

        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $kpis, "KPI '{$key}' no encontrado en el resultado.");
        }
    }

    /** @test */
    public function kpis_total_revenue_suma_solo_ordenes_completadas(): void
    {
        Order::factory()->create(['status' => 'completed', 'total' => 100.00]);
        Order::factory()->create(['status' => 'completed', 'total' => 50.00]);
        Order::factory()->create(['status' => 'pending',   'total' => 200.00]); // No debe contar

        $kpis = $this->service->kpis();

        $this->assertEquals(150.00, $kpis['total_revenue']);
    }

    /** @test */
    public function kpis_total_users_cuenta_todos_los_usuarios(): void
    {
        User::factory(5)->create();

        $kpis = $this->service->kpis();

        $this->assertEquals(5, $kpis['total_users']);
    }

    /** @test */
    public function kpis_conversion_rate_es_cero_sin_usuarios(): void
    {
        $kpis = $this->service->kpis();

        $this->assertEquals(0, $kpis['conversion_rate']);
    }

    /** @test */
    public function kpis_conversion_rate_calcula_compradores_sobre_total_usuarios(): void
    {
        // 2 usuarios que han comprado, 2 que no
        $buyer1 = User::factory()->create();
        $buyer2 = User::factory()->create();
        User::factory()->create(); // No comprador
        User::factory()->create(); // No comprador

        Order::factory()->create(['user_id' => $buyer1->id, 'status' => 'completed']);
        Order::factory()->create(['user_id' => $buyer2->id, 'status' => 'completed']);

        $kpis = $this->service->kpis();

        // 2 compradores / 4 usuarios = 50%
        $this->assertEquals(50.0, $kpis['conversion_rate']);
    }

    // ══════════════════════════════════════════════════════════════
    // revenueByDay()
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function revenue_by_day_devuelve_array_con_30_entradas_por_defecto(): void
    {
        $result = $this->service->revenueByDay();

        $this->assertCount(30, $result);
    }

    /** @test */
    public function revenue_by_day_cada_entrada_tiene_claves_date_label_total_orders(): void
    {
        $result = $this->service->revenueByDay();

        foreach ($result as $entry) {
            $this->assertArrayHasKey('date',   $entry);
            $this->assertArrayHasKey('label',  $entry);
            $this->assertArrayHasKey('total',  $entry);
            $this->assertArrayHasKey('orders', $entry);
        }
    }

    /** @test */
    public function revenue_by_day_suma_solo_ordenes_completed(): void
    {
        Order::factory()->create(['status' => 'completed', 'total' => 50.00]);
        Order::factory()->create(['status' => 'pending',   'total' => 100.00]);

        $result  = $this->service->revenueByDay();
        $today   = now()->toDateString();
        $todayEntry = collect($result)->firstWhere('date', $today);

        $this->assertNotNull($todayEntry);
        $this->assertEquals(50.00, $todayEntry['total']);
    }

    /** @test */
    public function revenue_by_day_dias_sin_ventas_tienen_total_cero(): void
    {
        $result = $this->service->revenueByDay();

        foreach ($result as $entry) {
            $this->assertEquals(0, $entry['total']);
        }
    }

    // ══════════════════════════════════════════════════════════════
    // topProducts()
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function top_products_devuelve_maximo_5_por_defecto(): void
    {
        $products = Product::factory()->count(6)->create();

        foreach ($products as $product) {
            $order = Order::factory()->create(['status' => 'completed']);
            \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);
        }

        $result = $this->service->topProducts();

        $this->assertLessThanOrEqual(5, count($result));
    }

    /** @test */
    public function top_products_ordena_por_ventas_descendente(): void
    {
        $productA = Product::factory()->create(['name' => 'Product A']);
        $productB = Product::factory()->create(['name' => 'Product B']);

        // A tiene 3 ventas, B tiene 1
        for ($i = 0; $i < 3; $i++) {
            $order = Order::factory()->create(['status' => 'completed']);
            \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $productA->id]);
        }
        $order = Order::factory()->create(['status' => 'completed']);
        \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $productB->id]);

        $result = $this->service->topProducts();

        $this->assertEquals('Product A', $result[0]['name']);
    }

    /** @test */
    public function top_products_incluye_revenue_correcto(): void
    {
        $product = Product::factory()->create(['name' => 'Revenue Product']);

        $order1 = Order::factory()->create(['status' => 'completed']);
        \App\Models\OrderItem::factory()->create(['order_id' => $order1->id, 'product_id' => $product->id, 'unit_price' => 25.00]);
        $order2 = Order::factory()->create(['status' => 'completed']);
        \App\Models\OrderItem::factory()->create(['order_id' => $order2->id, 'product_id' => $product->id, 'unit_price' => 25.00]);

        $result = $this->service->topProducts();

        $this->assertEquals(50.00, $result[0]['revenue']);
    }

    /** @test */
    public function top_products_vacio_sin_ordenes(): void
    {
        $result = $this->service->topProducts();

        $this->assertEmpty($result);
    }

    // ══════════════════════════════════════════════════════════════
    // usersByDay()
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function users_by_day_devuelve_array_con_30_entradas(): void
    {
        $result = $this->service->usersByDay();

        $this->assertCount(30, $result);
    }

    /** @test */
    public function users_by_day_cuenta_usuarios_del_dia_correcto(): void
    {
        User::factory()->count(2)->create();

        $result   = $this->service->usersByDay();
        $today    = now()->toDateString();
        $todayEntry = collect($result)->firstWhere('date', $today);

        $this->assertNotNull($todayEntry);
        $this->assertEquals(2, $todayEntry['total']);
    }

    /** @test */
    public function users_by_day_dias_sin_registros_tienen_total_cero(): void
    {
        $result = $this->service->usersByDay();

        foreach ($result as $entry) {
            $this->assertEquals(0, $entry['total']);
        }
    }
}
