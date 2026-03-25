<!DOCTYPE html>
<html>
<head>
    <style>
        body { background-color: #000; margin: 0; padding: 0; font-family: 'Courier New', Courier, monospace; }
        .container { max-width: 600px; margin: 20px auto; border: 1px solid #ff3300; background-color: #0a0a0a; padding: 40px; }
        .header { border-bottom: 2px solid #ff3300; padding-bottom: 20px; text-align: center; }
        .lava-text { color: #ff3300; text-transform: uppercase; letter-spacing: 5px; font-weight: bold; font-size: 24px; }
        .content { color: #cccccc; margin-top: 30px; line-height: 1.6; font-size: 14px; }
        .warning { color: #ffcc00; font-size: 12px; margin-bottom: 20px; }
        .btn-container { text-align: center; margin-top: 40px; }
        .btn { 
            background-color: transparent; 
            color: #ff3300; 
            border: 2px solid #ff3300; 
            padding: 15px 30px; 
            text-decoration: none; 
            font-weight: bold; 
            text-transform: uppercase;
            letter-spacing: 2px;
            display: inline-block;
        }
        .btn:hover { background-color: #ff3300; color: #000; }
        .footer { margin-top: 50px; font-size: 10px; color: #444; border-top: 1px solid #222; padding-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="lava-text">LAVA_CORE</div>
            <div style="color: #444; font-size: 10px; margin-top: 5px;">SECURITY_ENFORCEMENT_PROTOCOL</div>
        </div>

        <div class="content">
            <p class="warning">>> ALERTA: SOLICITUD DE REGENERACIÓN DE CREDENCIALES DETECTADA.</p>
            <p>Saludos, <strong>{{ $user }}</strong>.</p>
            <p>El sistema ha generado un puente de acceso temporal para su Identity_UUID. Este enlace expirará en 60 minutos por protocolos de seguridad térmica.</p>
            
            <div class="btn-container">
                <a href="{{ $url }}" class="btn">EJECUTAR_SOBREESCRITURA</a>
            </div>

            <p style="margin-top: 40px;">Si no ha solicitado este cambio, por favor ignore este mensaje. El núcleo permanecerá cifrado.</p>
        </div>

        <div class="footer">
            TRACE_ID: {{ uniqid() }}<br>
            LAVA_CORE_SYSTEM V2.7 // ENCRYPTED_BY_LAVA_VAULT
        </div>
    </div>
</body>
</html>