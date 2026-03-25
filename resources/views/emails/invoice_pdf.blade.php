<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #1a1a1a; margin: 0; padding: 0; }
        .invoice-box { max-width: 800px; margin: auto; padding: 30px; font-size: 16px; line-height: 24px; }
        .top { border-bottom: 2px solid #ff4d00; padding-bottom: 20px; margin-bottom: 20px; }
        .title { color: #ff4d00; font-size: 45px; line-height: 45px; font-weight: bold; }
        .info-table { width: 100%; line-height: inherit; text-align: left; border-collapse: collapse; }
        .info-table td { padding: 5px; vertical-align: top; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 40px; }
        .items-table th { background: #f8f8f8; border-bottom: 1px solid #ddd; padding: 10px; text-align: left; }
        .items-table td { padding: 10px; border-bottom: 1px solid #eee; }
        .total { text-align: right; margin-top: 30px; font-size: 20px; font-weight: bold; color: #ff4d00; }
        .footer { margin-top: 50px; font-size: 12px; color: #777; text-align: center; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="invoice-box">
        <table class="info-table">
            <tr class="top">
                <td class="title">LAVA</td>
                <td style="text-align: right;">
                    Factura: #{{ str_pad($order->id, 8, '0', STR_PAD_LEFT) }}<br>
                    Fecha: {{ $order->created_at->format('d/m/Y') }}<br>
                    Estado: PAGADO
                </td>
            </tr>
            <tr>
                <td>
                    <strong>Emisor:</strong><br>
                    LAVA_MARKET S.L.<br>
                    Terminal Core Node 01<br>
                    support@lavamarket.com
                </td>
                <td style="text-align: right;">
                    <strong>Cliente:</strong><br>
                    {{ $order->user->name }}<br>
                    {{ $order->user->email }}
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Descripción del Producto</th>
                    <th>Cantidad</th>
                    <th>Precio Unitario</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->orderItems as $item)
                <tr>
                    <td>{{ $item->product->name ?? '—' }}</td>
                    <td>1</td>
                    <td>{{ number_format($item->unit_price, 2) }}€</td>
                    <td>{{ number_format($item->unit_price, 2) }}€</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="total">
            TOTAL: {{ number_format($order->total, 2) }}€
        </div>

        <div class="footer">
            Gracias por confiar en el ecosistema LAVA.<br>
            Esta es una factura generada automáticamente. Registro de transacción ID: {{ $order->id }}
        </div>
    </div>
</body>
</html>
