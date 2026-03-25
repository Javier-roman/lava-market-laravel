<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>RESTORE_ACCESS | LAVA_CORE</title>
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lava-animation.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-shared.css') }}">
</head>
<body>
    <canvas id="lava-canvas"></canvas>
    <div class="scanline"></div>

    <div class="auth-container">
        <div class="premium-card">

            <div class="auth-header">
                <h1 class="auth-title">LAVA_CORE</h1>
                <p class="auth-subtitle" style="color:#ff4d00;">Recovery_Protocol</p>
            </div>

            @if(session('status'))
                <div class="alert-lava alert-lava-success">
                    @php
                        $statusMsg = session('status');
                        // Traducir claves de Laravel a mensajes legibles
                        $mensajes = [
                            'passwords.sent'     => 'LINK_TRANSMITTED: Si el email existe en el sistema, recibirás el enlace en breve.',
                            'passwords.throttled'=> 'RATE_LIMIT: Espera unos minutos antes de solicitar otro enlace.',
                            'passwords.token'    => 'TOKEN_EXPIRED: El enlace ha expirado. Solicita uno nuevo.',
                            'passwords.user'     => 'LINK_TRANSMITTED: Si el email existe en el sistema, recibirás el enlace en breve.',
                        ];
                        $display = $mensajes[$statusMsg] ?? $statusMsg;
                    @endphp
                    >> {{ $display }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert-lava alert-lava-error">
                    @foreach($errors->all() as $error)
                        <div>>> {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="auth-info-box">
                <span class="auth-info-box-label">>> INSTRUCCIONES</span>
                <p class="auth-description">
                    Introduce tu Identity_UUID para recibir un enlace de restauración de acceso.
                </p>
            </div>

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="input-group">
                    <label class="label-tech">Identity_UUID</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="input-lava {{ $errors->has('email') ? 'input-error' : '' }}"
                           placeholder="user@lava.core" autocomplete="email" autofocus>
                </div>
                <div style="margin-top:28px;">
                    <button type="submit" class="lava-button orbitron">SEND_RECOVERY_LINK</button>
                </div>
            </form>

            <div class="auth-footer auth-footer-center">
                <a href="{{ route('login') }}" class="auth-link">[ ABORT_AND_RETURN ]</a>
            </div>

        </div>
    </div>

<script>
    const canvas = document.getElementById('lava-canvas');
    const ctx    = canvas.getContext('2d');
    let pts = [];
    function resize(){ canvas.width=window.innerWidth; canvas.height=window.innerHeight; }
    window.addEventListener('resize', resize); resize();
    class LavaBall {
        constructor(){ this.init(); }
        init(){
            this.x=Math.random()*canvas.width; this.y=Math.random()*canvas.height;
            this.r=Math.random()*100+50; this.vx=(Math.random()-.5)*1.2; this.vy=(Math.random()-.5)*1.2;
            this.a=Math.random()*Math.PI*2; this.as=Math.random()*.02;
            this.c=['#ff3300','#ff6600','#cc2200','#ffcc00'][Math.floor(Math.random()*4)];
        }
        update(){
            this.a+=this.as; this.x+=this.vx+Math.sin(this.a)*.5; this.y+=this.vy+Math.cos(this.a)*.5;
            this.cr=this.r+Math.sin(this.a)*15;
            if(this.x>canvas.width+150) this.x=-150; if(this.x<-150) this.x=canvas.width+150;
            if(this.y>canvas.height+150) this.y=-150; if(this.y<-150) this.y=canvas.height+150;
        }
        draw(){
            let g=ctx.createRadialGradient(this.x,this.y,0,this.x,this.y,this.cr);
            g.addColorStop(0,this.c); g.addColorStop(1,'transparent');
            ctx.beginPath(); ctx.arc(this.x,this.y,this.cr,0,Math.PI*2);
            ctx.fillStyle=g; ctx.globalCompositeOperation='screen'; ctx.fill();
        }
    }
    for(let i=0;i<18;i++) pts.push(new LavaBall());
    (function animate(){
        ctx.globalCompositeOperation='source-over';
        ctx.fillStyle='rgba(0,0,0,0.15)'; ctx.fillRect(0,0,canvas.width,canvas.height);
        pts.forEach(p=>{ p.update(); p.draw(); });
        requestAnimationFrame(animate);
    })();
</script>
</body>
</html>
