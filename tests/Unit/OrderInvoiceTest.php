<?php

namespace Tests\Unit;

use App\Mail\OrderInvoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * LAVA_ORDER_INVOICE_TESTS
 *
 * Tests unitarios del Mailable OrderInvoice.
 * Verifica asunto, destinatario, encola, adjunto PDF y acceso a la orden.
 */
class OrderInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(): Order
    {
        $user    = User::factory()->create(['email' => 'buyer@lava.core', 'email_verified_at' => now()]);
        $product = Product::factory()->create(['name' => 'Test Module', 'price' => 49.99]);

        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status'  => 'completed',
            'total'   => 49.99,
        ]);

        \App\Models\OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'unit_price' => 49.99,
        ]);

        return $order;
    }

    /** @test */
    public function order_invoice_tiene_asunto_correcto(): void
    {
        Mail::fake();

        $order = $this->makeOrder();

        Mail::to($order->user->email)->queue(new OrderInvoice($order));

        Mail::assertQueued(OrderInvoice::class, function ($mail) use ($order) {
            $mail->build(); // populate subject
            $expected = 'FACTURA_#' . str_pad($order->id, 6, '0', STR_PAD_LEFT);
            return str_contains($mail->subject, 'FACTURA') && str_contains($mail->subject, str_pad($order->id, 6, '0', STR_PAD_LEFT));
        });
    }

    /** @test */
    public function order_invoice_va_al_email_del_usuario(): void
    {
        Mail::fake();

        $order = $this->makeOrder();

        Mail::to($order->user->email)->queue(new OrderInvoice($order));

        Mail::assertQueued(OrderInvoice::class, fn($m) => $m->hasTo($order->user->email));
    }

    /** @test */
    public function order_invoice_se_encola_correctamente(): void
    {
        Mail::fake();

        $order = $this->makeOrder();

        // Simulate what OrderService::dispatchInvoice() does
        Mail::to($order->user->email)->queue(new OrderInvoice($order));

        Mail::assertQueued(OrderInvoice::class);
    }

    /** @test */
    public function order_invoice_adjunta_pdf(): void
    {
        $order    = $this->makeOrder();
        $mailable = new OrderInvoice($order);
        $built    = $mailable->build();

        // rawAttachments holds attachData() entries
        $this->assertNotEmpty($built->rawAttachments, 'El email debe tener al menos un adjunto');

        $mime = $built->rawAttachments[0]['options']['mime'] ?? null;
        $this->assertEquals('application/pdf', $mime);
    }

    /** @test */
    public function order_invoice_contiene_datos_de_la_orden(): void
    {
        $order    = $this->makeOrder();
        $mailable = new OrderInvoice($order);

        $this->assertEquals($order->id, $mailable->order->id);
    }
}
