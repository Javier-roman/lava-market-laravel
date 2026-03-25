<!DOCTYPE html>
<html>
<head>
    <style>
        body { background-color: #0a0a0a; color: #d1d1d1; font-family: 'Courier New', Courier, monospace; padding: 20px; }
        .container { border: 1px solid #ff4d00; padding: 20px; max-width: 600px; margin: auto; }
        .header { color: #ff4d00; font-weight: bold; border-bottom: 1px solid #333; padding-bottom: 10px; }
        .content { margin-top: 20px; line-height: 1.6; }
        .highlight { color: #ff4d00; }
        .footer { margin-top: 30px; font-size: 10px; color: #444; border-top: 1px solid #333; padding-top: 10px; }
        .btn { display: inline-block; padding: 10px 20px; background: #ff4d00; color: #fff; text-decoration: none; font-weight: bold; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            > LAVA_MARKET // SYSTEM_NOTIFICATION
        </div>
        <div class="content">
            Hola, <span class="highlight">{{ $order->user->name }}</span>.<br><br>
            Se ha detectado una nueva transacción exitosa en el nodo: <span class="highlight">#{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</span>.<br>
            Los activos han sido transferidos a tu <span class="highlight">ASSET_VAULT</span> y están listos para su descarga inmediata.
            <br><br>
            DETALLES DEL MÓDULO:<br>
            - Identificador: {{ $order->orderItems->first()?->product?->name ?? 'N/A' }}<br>
            - Créditos transferidos: {{ number_format($order->total ?? 0, 2) }}€<br>
            <br>
            Hemos adjuntado el registro oficial (PDF) a este mensaje para tus archivos de auditoría.
        </div>
        <a href="{{ route('profile.edit') }}" class="btn">> ACCEDER_AL_TERMINAL</a>
        <div class="footer">
            V.2.7_IDENTITY_MANAGER // ENCRIPTACIÓN_ACTIVA // NO RESPONDER A ESTE EMAIL.
        </div>
    </div>
</body>
</html>