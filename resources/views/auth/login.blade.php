<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SECURE_ACCESS | LAVA_CORE</title>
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
                <p class="auth-subtitle">Authentication_Node</p>
            </div>

            @if($errors->any())
                <div class="alert-lava alert-lava-error">
                    @foreach($errors->all() as $error)
                        <div>>> {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @if(session('status'))
                <div class="alert-lava alert-lava-success">
                    >> {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" id="lava-login-form"
                  onsubmit="return handleSecureSubmit(event)">
                @csrf
                <div style="position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden;">
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="input-group">
                    <label class="label-tech">Identity_UUID</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="input-lava {{ $errors->has('email') ? 'input-error' : '' }}"
                           placeholder="user@lava.core" autocomplete="email">
                </div>

                <div class="input-group" style="margin-top:20px;">
                    <label class="label-tech">Access_Cipher</label>
                    <input type="password" name="password" required
                           class="input-lava" placeholder="••••••••" autocomplete="current-password">
                    <div class="recovery-link-container">
                        <a href="{{ route('password.request') }}" class="recovery-link">
                            <span class="tech-arrow">></span> [ RECOVER_ACCESS ]
                        </a>
                    </div>
                </div>

                <input type="hidden" name="movement_seed" id="movement_seed">

                <div style="margin-top:28px;">
                    <button type="submit" class="lava-button orbitron">INITIALIZE_LINK</button>
                </div>
            </form>

            <div class="auth-footer auth-footer-center">
                <a href="{{ route('register') }}" class="auth-link">
                    > [ CREATE_NEW_IDENTITY ]
                </a>
            </div>

            <div class="auth-footer">
                <div class="auth-footer-row auth-meta">
                    <span>IP_TRACE: {{ request()->ip() }}</span>
                    <span>LAVA_CORE_V3.0</span>
                </div>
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

    let entropy = [];
    window.addEventListener('mousemove', e => {
        if(entropy.length < 50) entropy.push(`${e.clientX}${e.clientY}${Date.now()%100}`);
    });
    function handleSecureSubmit(e) {
        e.preventDefault();
        const seed = document.getElementById('movement_seed');
        if(entropy.length >= 8) seed.value = btoa(entropy.join('')).substring(0,12);
        e.target.submit();
    }
</script>
</body>
</html>
