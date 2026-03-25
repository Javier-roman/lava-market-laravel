<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>CREATE_IDENTITY | LAVA_CORE</title>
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
                <h1 class="auth-title">NEW_IDENTITY</h1>
                <p class="auth-subtitle">Registering_Neural_Link</p>
            </div>

            @if($errors->any())
                <div class="alert-lava alert-lava-error">
                    @foreach($errors->all() as $error)
                        <div>>> {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" id="lava-register-form">
                @csrf
                <div style="position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden;">
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="input-group">
                    <label class="label-tech">Full_Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="input-lava {{ $errors->has('name') ? 'input-error' : '' }}"
                           placeholder="John Doe" autocomplete="name">
                </div>

                <div class="input-group" style="margin-top:18px;">
                    <label class="label-tech">Identity_UUID</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="input-lava {{ $errors->has('email') ? 'input-error' : '' }}"
                           placeholder="user@lava.core" autocomplete="email">
                </div>

                <div class="input-group" style="margin-top:18px;">
                    <label class="label-tech">Access_Cipher <span style="color:#333;">(MIN. 8)</span></label>
                    <input type="password" name="password" required
                           class="input-lava {{ $errors->has('password') ? 'input-error' : '' }}"
                           placeholder="••••••••" autocomplete="new-password">
                </div>

                <div class="input-group" style="margin-top:18px;">
                    <label class="label-tech">Confirm_Cipher</label>
                    <input type="password" name="password_confirmation" required
                           class="input-lava" placeholder="••••••••" autocomplete="new-password">
                </div>

                <input type="hidden" name="movement_seed" id="movement_seed">

                <div style="margin-top:28px;">
                    <button type="submit" class="lava-button orbitron">
                        ESTABLISH_LINK
                    </button>
                </div>
            </form>

            <div class="auth-footer auth-footer-center">
                <a href="{{ route('login') }}" class="auth-link">
                    [ ALREADY_REGISTERED — LOGIN ]
                </a>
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
            this.r=Math.random()*80+40; this.vx=(Math.random()-.5)*1; this.vy=(Math.random()-.5)*1;
            this.a=Math.random()*Math.PI*2; this.as=Math.random()*.01;
            this.c=['#ff3300','#ff6600','#cc2200'][Math.floor(Math.random()*3)];
        }
        update(){
            this.a+=this.as; this.x+=this.vx+Math.sin(this.a)*.4; this.y+=this.vy+Math.cos(this.a)*.4;
            if(this.x>canvas.width+100) this.x=-100; if(this.x<-100) this.x=canvas.width+100;
            if(this.y>canvas.height+100) this.y=-100; if(this.y<-100) this.y=canvas.height+100;
        }
        draw(){
            let g=ctx.createRadialGradient(this.x,this.y,0,this.x,this.y,this.r);
            g.addColorStop(0,this.c); g.addColorStop(1,'transparent');
            ctx.beginPath(); ctx.arc(this.x,this.y,this.r,0,Math.PI*2);
            ctx.fillStyle=g; ctx.globalCompositeOperation='screen'; ctx.fill();
        }
    }
    for(let i=0;i<15;i++) pts.push(new LavaBall());
    (function animate(){
        ctx.globalCompositeOperation='source-over';
        ctx.fillStyle='rgba(0,0,0,0.1)'; ctx.fillRect(0,0,canvas.width,canvas.height);
        pts.forEach(p=>{ p.update(); p.draw(); });
        requestAnimationFrame(animate);
    })();

    // Captura opcional del movimiento del ratón para el lava_stamp
    // No bloquea el envío — es solo un seed de entropía decorativo
    let trace = [];
    window.addEventListener('mousemove', e => {
        if (trace.length < 100) trace.push(`${e.clientX}${e.clientY}${Date.now() % 100}`);
    });
    document.getElementById('lava-register-form').addEventListener('submit', () => {
        if (trace.length > 0) {
            document.getElementById('movement_seed').value = trace.join('-');
        }
    });
</script>
</body>
</html>
