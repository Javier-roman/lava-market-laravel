<?php

namespace Tests\Unit;

use App\Models\License;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\LicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_LICENSE_SERVICE_TESTS
 *
 * Tests unitarios del LicenseService.
 * Comprueba generación y unicidad de claves de licencia.
 */
class LicenseServiceTest extends TestCase
{
    use RefreshDatabase;

    private LicenseService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LicenseService();
    }

    /** @test */
    public function generate_for_order_item_crea_clave_con_formato_lava(): void
    {
        $order     = Order::factory()->create(['status' => 'completed']);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id]);

        $license = $this->service->generateForOrderItem($orderItem);

        // Formato: LAVA-XXXX-XXXX-XXXX (19 caracteres)
        $this->assertMatchesRegularExpression('/^LAVA-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $license->license_key);
        $this->assertEquals(19, strlen($license->license_key));
    }

    /** @test */
    public function generate_for_order_item_guarda_la_clave_en_la_licencia(): void
    {
        $order     = Order::factory()->create(['status' => 'completed']);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id]);

        $license = $this->service->generateForOrderItem($orderItem);

        $this->assertDatabaseHas('licenses', [
            'order_item_id' => $orderItem->id,
            'license_key'   => $license->license_key,
        ]);
    }

    /** @test */
    public function generate_for_order_item_activa_la_licencia_con_timestamp(): void
    {
        $order     = Order::factory()->create(['status' => 'completed']);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id]);

        $license = $this->service->generateForOrderItem($orderItem);

        $this->assertNotNull($license->activated_at);
    }

    /** @test */
    public function dos_order_items_no_pueden_tener_la_misma_license_key(): void
    {
        $order      = Order::factory()->create(['status' => 'completed']);
        $orderItem1 = OrderItem::factory()->create(['order_id' => $order->id]);
        $orderItem2 = OrderItem::factory()->create(['order_id' => $order->id]);

        $license1 = $this->service->generateForOrderItem($orderItem1);
        $license2 = $this->service->generateForOrderItem($orderItem2);

        $this->assertNotEquals($license1->license_key, $license2->license_key);

        // La unicidad también está garantizada a nivel de base de datos
        $this->assertDatabaseHas('licenses', ['order_item_id' => $orderItem1->id, 'license_key' => $license1->license_key]);
        $this->assertDatabaseHas('licenses', ['order_item_id' => $orderItem2->id, 'license_key' => $license2->license_key]);
    }

    /** @test */
    public function clave_empieza_siempre_con_LAVA(): void
    {
        $order     = Order::factory()->create(['status' => 'completed']);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id]);

        $license = $this->service->generateForOrderItem($orderItem);

        $this->assertStringStartsWith('LAVA-', $license->license_key);
    }
}
