<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf; // Asegúrate de haber instalado barryvdh/laravel-dompdf

class OrderInvoice extends Mailable
{
    use Queueable, SerializesModels;

    public $order;

    /**
     * Al pasar la $order al constructor, estará disponible en la vista del email.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Construye el mensaje, genera el PDF y lo adjunta.
     */
    public function build()
    {
        // 1. Generamos el PDF usando una vista específica (la crearemos en el siguiente paso)
        $pdf = Pdf::loadView('emails.invoice_pdf', [
            'order' => $this->order
        ]);

        // 2. Montamos el email
        return $this->view('emails.order_confirmation') // El cuerpo del email
            ->subject('LAVA_MARKET // FACTURA_#' . str_pad($this->order->id, 6, '0', STR_PAD_LEFT))
            ->attachData($pdf->output(), "factura_lava_{$this->order->id}.pdf", [
                'mime' => 'application/pdf',
            ]);
    }
}