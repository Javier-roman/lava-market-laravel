<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>RESET_CIPHER | LAVA_CORE</title>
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
                <h1 class="auth-title">RESET_CIPHER</h1>
                <p class="auth-subtitle">Establishing_New_Access_Key</p>
            </div>

            {{-- Errores ARRIBA del formulario --}}
            @if($errors->any())
                <div class="alert-lava alert-lava-error">
                    @foreach($errors->all() as $error)
                        <div>>> {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">

                <div class="input-group">
                    <label class="label-tech">Identity_UUID</label>
                    <input type="email" value="{{ $email }}" class="input-lava" disabled
                           style="opacity:0.35;">
                </div>

                <div class="input-group" style="margin-top:20px;">
                    <label class="label-tech">New_Access_Cipher</label>
                    <input type="password" name="password" required
                           class="input-lava {{ $errors->has('password') ? 'input-error' : '' }}"
                           placeholder="••••••••" autocomplete="new-password" autofocus>
                </div>

                <div class="input-group" style="margin-top:20px;">
                    <label class="label-tech">Confirm_Cipher</label>
                    <input type="password" name="password_confirmation" required
                           class="input-lava" placeholder="••••••••" autocomplete="new-password">
                </div>

                <div style="margin-top:28px;">
                    <button type="submit" class="lava-button orbitron">EXECUTE_OVERWRITE</button>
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
            this.c=['#ff3300','#ff6600','#cc2200'][Math.floor(Math.random()*3)];
        }
        update(){
            this.a+=this.as; this.x+=this.vx; this.y+=this.vy;
            this.cr=this.r+Math.sin(this.a)*10;
            if(this.x>canvas.width+100||this.x<-100) this.vx*=-1;
            if(this.y>canvas.height+100||this.y<-100) this.vy*=-1;
        }
        draw(){
            let g=ctx.createRadialGradient(this.x,this.y,0,this.x,this.y,this.cr);
            g.addColorStop(0,this.c); g.addColorStop(1,'transparent');
            ctx.beginPath(); ctx.arc(this.x,this.y,this.cr,0,Math.PI*2);
            ctx.fillStyle=g; ctx.globalCompositeOperation='screen'; ctx.fill();
        }
    }
    for(let i=0;i<15;i++) pts.push(new LavaBall());
    (function animate(){
        ctx.globalCompositeOperation='source-over';
        ctx.fillStyle='rgba(0,0,0,0.15)'; ctx.fillRect(0,0,canvas.width,canvas.height);
        pts.forEach(p=>{ p.update(); p.draw(); });
        requestAnimationFrame(animate);
    })();
</script>
</body>
</html>
