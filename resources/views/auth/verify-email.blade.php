<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>VERIFY_NODE | LAVA_CORE</title>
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
                <div style="font-size:32px; color:#ff4d00; margin-bottom:14px;">◈</div>
                <h1 class="auth-title">IDENTITY_PENDING</h1>
                <p class="auth-subtitle">Email_Verification_Required</p>
            </div>

            @if(session('status') === 'VERIFICATION_LINK_TRANSMITTED')
                <div class="alert-lava alert-lava-success">
                    >> LINK_TRANSMITTED_TO_COMM_LINK
                </div>
            @endif

            <div class="auth-info-box">
                <span class="auth-info-box-label">>> PROTOCOLO_DE_ACTIVACIÓN_PENDIENTE</span>
                <p class="auth-description">
                    Se ha enviado un enlace de verificación a tu dirección de correo.<br><br>
                    Accede a tu bandeja de entrada y confirma tu identidad para activar el nodo.
                </p>
            </div>

            <form method="POST" action="{{ route('verification.send') }}" style="margin-bottom:16px;">
                @csrf
                <button type="submit" class="lava-button">RETRANSMIT_LINK</button>
            </form>

            <div class="auth-footer auth-footer-center">
                <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="auth-link"
                            style="background:none; border:none; cursor:pointer; font-family:'Orbitron',sans-serif; font-size:9px; letter-spacing:2px;">
                        > DISCONNECT_SESSION
                    </button>
                </form>
                <div class="auth-meta" style="margin-top:14px;">
                    NODE: {{ Auth::user()->email }}
                </div>
            </div>

        </div>
    </div>

    <script>
    (function(){
        const c = document.getElementById('lava-canvas');
        const ctx = c.getContext('2d');
        let pts = [];
        function resize(){ c.width=window.innerWidth; c.height=window.innerHeight; }
        window.addEventListener('resize', resize); resize();
        class B {
            constructor(){ this.init(); }
            init(){
                this.x=Math.random()*c.width; this.y=Math.random()*c.height;
                this.r=Math.random()*80+30; this.vx=(Math.random()-.5)*.8; this.vy=(Math.random()-.5)*.8;
                this.a=Math.random()*Math.PI*2; this.as=Math.random()*.015;
                this.col=['#ff3300','#ff6600','#cc2200'][Math.floor(Math.random()*3)];
            }
            update(){
                this.a+=this.as; this.x+=this.vx+Math.sin(this.a)*.3; this.y+=this.vy+Math.cos(this.a)*.3;
                if(this.x>c.width+100)this.x=-100; if(this.x<-100)this.x=c.width+100;
                if(this.y>c.height+100)this.y=-100; if(this.y<-100)this.y=c.height+100;
            }
            draw(){
                let g=ctx.createRadialGradient(this.x,this.y,0,this.x,this.y,this.r);
                g.addColorStop(0,this.col); g.addColorStop(1,'transparent');
                ctx.beginPath(); ctx.arc(this.x,this.y,this.r,0,Math.PI*2);
                ctx.fillStyle=g; ctx.globalCompositeOperation='screen'; ctx.fill();
            }
        }
        for(let i=0;i<12;i++) pts.push(new B());
        (function loop(){
            ctx.globalCompositeOperation='source-over';
            ctx.fillStyle='rgba(0,0,0,0.12)'; ctx.fillRect(0,0,c.width,c.height);
            pts.forEach(p=>{ p.update(); p.draw(); });
            requestAnimationFrame(loop);
        })();
    })();
    </script>
</body>
</html>
