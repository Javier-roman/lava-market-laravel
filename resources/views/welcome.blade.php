<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAVA_MARKET | NEURAL SOFTWARE MARKETPLACE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --orange: #ff4d00;
            --red:    #8b0000;
            --bg:     #020205;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html { scroll-behavior: smooth; }

        body {
            background: var(--bg);
            color: #e2e8f0;
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }

        .orbitron { font-family: 'Orbitron', sans-serif; }

        /* ── CANVAS ──────────────────────────────────────────── */
        #lava-canvas {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            filter: blur(60px);
            opacity: 0.25;
            pointer-events: none;
        }

        /* ── NAV ─────────────────────────────────────────────── */
        nav {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(2, 2, 5, 0.85);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 77, 0, 0.1);
        }

        .nav-link {
            font-family: 'Orbitron', sans-serif;
            font-size: 9px;
            color: #888;
            letter-spacing: 3px;
            text-transform: uppercase;
            text-decoration: none;
            transition: color 0.2s;
        }
        .nav-link:hover { color: var(--orange); }

        .nav-btn {
            font-family: 'Orbitron', sans-serif;
            font-size: 9px;
            letter-spacing: 3px;
            text-transform: uppercase;
            text-decoration: none;
            padding: 8px 18px;
            border: 1px solid;
            transition: all 0.2s ease;
        }
        .nav-btn-ghost {
            border-color: rgba(255,255,255,0.15);
            color: #aaa;
        }
        .nav-btn-ghost:hover {
            border-color: var(--orange);
            color: var(--orange);
        }
        .nav-btn-solid {
            border-color: var(--orange);
            color: var(--orange);
            background: rgba(255,77,0,0.05);
        }
        .nav-btn-solid:hover {
            background: var(--orange);
            color: #000;
        }
        .nav-btn-admin {
            border-color: rgba(255,0,0,0.4);
            color: #ff0000;
            background: rgba(255,0,0,0.05);
            animation: pulse-red 2s infinite;
        }
        @keyframes pulse-red {
            0%,100% { box-shadow: 0 0 0 rgba(255,0,0,0); }
            50%      { box-shadow: 0 0 12px rgba(255,0,0,0.3); }
        }

        /* ── SCROLL REVEAL ───────────────────────────────────── */
        .reveal {
            opacity: 0;
            transform: translateY(40px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }
        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }
        .reveal-left {
            opacity: 0;
            transform: translateX(-40px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }
        .reveal-left.visible {
            opacity: 1;
            transform: translateX(0);
        }
        .reveal-right {
            opacity: 0;
            transform: translateX(40px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }
        .reveal-right.visible {
            opacity: 1;
            transform: translateX(0);
        }

        /* ── HERO ────────────────────────────────────────────── */
        .hero-section {
            position: relative;
            z-index: 10;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 0 5%;
        }

        .hero-tag {
            font-family: 'Orbitron', sans-serif;
            font-size: 9px;
            color: var(--orange);
            letter-spacing: 6px;
            text-transform: uppercase;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .hero-tag::before {
            content: '';
            width: 30px;
            height: 1px;
            background: var(--orange);
        }

        .hero-title {
            font-family: 'Orbitron', sans-serif;
            font-size: clamp(52px, 8vw, 110px);
            font-weight: 900;
            line-height: 0.95;
            letter-spacing: -2px;
            text-transform: uppercase;
        }

        .hero-title-outline {
            -webkit-text-stroke: 1.5px var(--orange);
            color: transparent;
        }

        .hero-desc {
            font-size: 14px;
            color: #666;
            max-width: 480px;
            line-height: 1.8;
            margin-top: 28px;
            font-weight: 300;
            letter-spacing: 0.5px;
        }

        .hero-desc span {
            color: #ccc;
            font-weight: 600;
        }

        .hero-cta {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            margin-top: 48px;
            font-family: 'Orbitron', sans-serif;
            font-size: 11px;
            letter-spacing: 4px;
            text-transform: uppercase;
            text-decoration: none;
            color: #000;
            background: var(--orange);
            padding: 16px 36px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .hero-cta::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transform: translateX(-100%);
            transition: transform 0.5s ease;
        }
        .hero-cta:hover::before { transform: translateX(100%); }
        .hero-cta:hover {
            background: #fff;
            box-shadow: 0 0 40px rgba(255,77,0,0.5);
        }
        .hero-cta-dot {
            width: 8px;
            height: 8px;
            background: #000;
            border-radius: 50%;
            animation: blink 1.5s ease infinite;
        }
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:0.2} }

        .hero-secondary-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 16px;
            margin-left: 4px;
            font-family: 'Orbitron', sans-serif;
            font-size: 9px;
            letter-spacing: 3px;
            color: #555;
            text-decoration: none;
            transition: color 0.2s;
        }
        .hero-secondary-link:hover { color: var(--orange); }

        /* ── STATS ───────────────────────────────────────────── */
        .stats-section {
            position: relative;
            z-index: 10;
            padding: 80px 5%;
            border-top: 1px solid rgba(255,77,0,0.08);
            border-bottom: 1px solid rgba(255,77,0,0.08);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-family: 'Orbitron', sans-serif;
            font-size: 48px;
            font-weight: 900;
            color: #fff;
            line-height: 1;
            display: block;
        }

        .stat-number .stat-suffix {
            color: var(--orange);
            font-size: 32px;
        }

        .stat-label {
            font-family: 'Orbitron', sans-serif;
            font-size: 8px;
            color: #444;
            letter-spacing: 4px;
            text-transform: uppercase;
            margin-top: 10px;
            display: block;
        }

        /* ── FEATURES ────────────────────────────────────────── */
        .features-section {
            position: relative;
            z-index: 10;
            padding: 120px 5%;
        }

        .section-label {
            font-family: 'Orbitron', sans-serif;
            font-size: 8px;
            color: var(--orange);
            letter-spacing: 6px;
            text-transform: uppercase;
            margin-bottom: 16px;
        }

        .section-title {
            font-family: 'Orbitron', sans-serif;
            font-size: clamp(28px, 4vw, 48px);
            font-weight: 900;
            text-transform: uppercase;
            line-height: 1.1;
            margin-bottom: 60px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1px;
            background: rgba(255,77,0,0.08);
            border: 1px solid rgba(255,77,0,0.08);
        }

        .feature-card {
            background: var(--bg);
            padding: 40px 32px;
            position: relative;
            overflow: hidden;
            transition: background 0.3s ease;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 3px;
            height: 0;
            background: var(--orange);
            transition: height 0.4s ease;
        }

        .feature-card:hover::before { height: 100%; }
        .feature-card:hover { background: rgba(255,77,0,0.02); }

        .feature-icon {
            font-size: 24px;
            margin-bottom: 20px;
            display: block;
        }

        .feature-title {
            font-family: 'Orbitron', sans-serif;
            font-size: 11px;
            color: #fff;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .feature-desc {
            font-size: 12px;
            color: #555;
            line-height: 1.7;
        }

        .feature-num {
            position: absolute;
            top: 24px;
            right: 24px;
            font-family: 'Orbitron', sans-serif;
            font-size: 32px;
            font-weight: 900;
            color: rgba(255,77,0,0.06);
        }

        /* ── TIMELINE ─────────────────────────────────────────── */
        .timeline-section {
            position: relative;
            z-index: 10;
            padding: 120px 5%;
            background: linear-gradient(180deg, transparent, rgba(255,77,0,0.02), transparent);
        }

        .timeline {
            position: relative;
            max-width: 800px;
            margin: 0 auto;
        }

        .timeline-line {
            position: absolute;
            left: 32px;
            top: 0;
            bottom: 0;
            width: 1px;
            background: linear-gradient(180deg, transparent, var(--orange), transparent);
        }

        .timeline-line-fill {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 0%;
            background: var(--orange);
            transition: height 1.5s ease;
            box-shadow: 0 0 8px rgba(255,77,0,0.6);
        }

        .timeline-item {
            display: flex;
            gap: 40px;
            margin-bottom: 60px;
            align-items: flex-start;
        }

        .timeline-dot {
            width: 65px;
            height: 65px;
            border: 1px solid rgba(255,77,0,0.3);
            border-radius: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-family: 'Orbitron', sans-serif;
            font-size: 9px;
            color: var(--orange);
            letter-spacing: 2px;
            background: var(--bg);
            position: relative;
            z-index: 2;
            transition: all 0.3s ease;
        }

        .timeline-item:hover .timeline-dot {
            background: rgba(255,77,0,0.1);
            border-color: var(--orange);
            box-shadow: 0 0 20px rgba(255,77,0,0.2);
        }

        .timeline-content { flex: 1; padding-top: 16px; }

        .timeline-step {
            font-family: 'Orbitron', sans-serif;
            font-size: 9px;
            color: var(--orange);
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .timeline-title-text {
            font-family: 'Orbitron', sans-serif;
            font-size: 16px;
            color: #fff;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .timeline-desc {
            font-size: 12px;
            color: #555;
            line-height: 1.7;
        }

        /* ── CTA FINAL ───────────────────────────────────────── */
        .final-cta {
            position: relative;
            z-index: 10;
            padding: 160px 5%;
            text-align: center;
            border-top: 1px solid rgba(255,77,0,0.08);
        }

        .final-cta-title {
            font-family: 'Orbitron', sans-serif;
            font-size: clamp(36px, 5vw, 72px);
            font-weight: 900;
            text-transform: uppercase;
            line-height: 1;
            margin-bottom: 24px;
        }

        .final-cta-sub {
            font-size: 13px;
            color: #555;
            letter-spacing: 2px;
            margin-bottom: 48px;
            font-family: 'Orbitron', sans-serif;
        }

        .cta-btn-large {
            display: inline-flex;
            align-items: center;
            gap: 16px;
            font-family: 'Orbitron', sans-serif;
            font-size: 12px;
            letter-spacing: 4px;
            text-transform: uppercase;
            text-decoration: none;
            color: var(--orange);
            border: 1px solid var(--orange);
            padding: 20px 48px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .cta-btn-large::before {
            content: '';
            position: absolute;
            inset: 0;
            background: var(--orange);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
            z-index: -1;
        }
        .cta-btn-large:hover {
            color: #000;
            box-shadow: 0 0 50px rgba(255,77,0,0.4);
        }
        .cta-btn-large:hover::before { transform: scaleX(1); }

        /* ── FOOTER ──────────────────────────────────────────── */
        footer {
            position: relative;
            z-index: 10;
            padding: 40px 5%;
            border-top: 1px solid rgba(255,255,255,0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer-brand {
            font-family: 'Orbitron', sans-serif;
            font-size: 12px;
            font-weight: 900;
            color: #fff;
            letter-spacing: 4px;
        }

        .footer-brand span { color: var(--orange); }

        .footer-copy {
            font-family: 'Orbitron', sans-serif;
            font-size: 8px;
            color: #222;
            letter-spacing: 3px;
        }

        /* ── PARALLAX HERO ───────────────────────────────────── */
        .parallax-bg {
            position: fixed;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background:
                radial-gradient(ellipse at 20% 50%, rgba(255,77,0,0.04) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 20%, rgba(139,0,0,0.06) 0%, transparent 50%);
            transition: transform 0.1s linear;
        }
    </style>
</head>
<body>

@if(session('status') && !str_starts_with(session('status'), 'passwords.'))
    <div style="position:fixed;top:0;left:0;right:0;z-index:9999;
                background:rgba(0,0,0,0.92);border-bottom:1px solid rgba(255,77,0,0.3);
                padding:12px 24px;font-family:'Orbitron',sans-serif;font-size:9px;
                color:#ff4d00;letter-spacing:3px;text-align:center;"
         id="flash-banner">
        >> {{ session('status') }}
        <button onclick="document.getElementById('flash-banner').remove()"
                style="margin-left:20px;background:none;border:none;color:#555;
                       cursor:pointer;font-size:10px;">✕</button>
    </div>
@endif


<canvas id="lava-canvas"></canvas>
<div class="parallax-bg" id="parallax-bg"></div>

{{-- ── NAV ──────────────────────────────────────────────────── --}}
<nav class="flex justify-between items-center px-10 py-5">
    <div class="orbitron text-xl font-black tracking-[0.2em]">
        LAVA<span style="color:var(--orange)">MARKET</span>
    </div>

    <div class="hidden md:flex items-center gap-8">
        <a href="#features" class="nav-link">Features</a>
        <a href="#how-it-works" class="nav-link">How_It_Works</a>
    </div>

    <div class="flex items-center gap-3">
        @auth
            @if(Auth::user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="nav-btn nav-btn-admin">GOD_MODE</a>
            @endif
            <a href="{{ route('profile.edit') }}" class="nav-btn nav-btn-ghost">[ TERMINAL ]</a>
            <div class="nav-btn" style="border-color:rgba(255,77,0,0.3);color:var(--orange);font-family:'Orbitron',sans-serif;font-size:9px;letter-spacing:2px;">
                {{ Auth::user()->name }}
            </div>
            <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                @csrf
                <button type="submit" class="nav-link" style="background:none;border:none;cursor:pointer;">Disconnect</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="nav-btn nav-btn-ghost">Login</a>
            <a href="{{ route('register') }}" class="nav-btn nav-btn-solid">Create_Identity</a>
        @endauth
    </div>
</nav>

{{-- ── HERO ───────────────────────────────────────────────────── --}}
<section class="hero-section">
    <div class="hero-tag">Neural Software Marketplace</div>

    <h1 class="hero-title">
        Software<br>
        <span class="hero-title-outline">Engineered.</span><br>
        Sold.
    </h1>

    <p class="hero-desc">
        Aplicaciones de gestión empresarial construidas sobre
        <span>arquitectura sólida</span>. Compra, activa y despliega
        en minutos con licencia verificada.
    </p>

    <div>
        <a href="{{ route('products.index') }}" class="hero-cta">
            <span class="hero-cta-dot"></span>
            Enter_Market
        </a>
        <br>
        @guest
        <a href="{{ route('register') }}" class="hero-secondary-link">
            > Create_Identity — Free
        </a>
        @endguest
    </div>
</section>

{{-- ── STATS ──────────────────────────────────────────────────── --}}
<section class="stats-section">
    @php
        $totalProducts = \App\Models\Product::count();
        $totalOrders   = \App\Models\Order::where('status','completed')->count();
        $totalUsers    = \App\Models\User::count();
    @endphp

    <div class="stat-item reveal">
        <span class="stat-number">
            <span class="counter" data-target="{{ $totalProducts }}">0</span>
            <span class="stat-suffix">+</span>
        </span>
        <span class="stat-label">Software_Modules</span>
    </div>

    <div class="stat-item reveal" style="transition-delay:0.15s">
        <span class="stat-number">
            <span class="counter" data-target="{{ $totalOrders }}">0</span>
            <span class="stat-suffix">+</span>
        </span>
        <span class="stat-label">Licenses_Activated</span>
    </div>

    <div class="stat-item reveal" style="transition-delay:0.3s">
        <span class="stat-number">
            <span class="counter" data-target="{{ $totalUsers }}">0</span>
            <span class="stat-suffix">+</span>
        </span>
        <span class="stat-label">Active_Nodes</span>
    </div>

    <div class="stat-item reveal" style="transition-delay:0.45s">
        <span class="stat-number">
            <span>24</span>
            <span class="stat-suffix">/7</span>
        </span>
        <span class="stat-label">System_Uptime</span>
    </div>
</section>

{{-- ── FEATURES ────────────────────────────────────────────────── --}}
<section class="features-section" id="features">
    <div class="reveal">
        <div class="section-label">> Core_Capabilities</div>
        <h2 class="section-title">
            Construido para<br>
            <span style="color:var(--orange)">escalar.</span>
        </h2>
    </div>

    <div class="features-grid">
        <div class="feature-card reveal">
            <span class="feature-num">01</span>
            <span class="feature-icon">⬡</span>
            <div class="feature-title">Licencia Verificada</div>
            <p class="feature-desc">Cada compra genera una clave única criptográfica. Activa tu software en segundos, sin fricciones.</p>
        </div>
        <div class="feature-card reveal" style="transition-delay:0.1s">
            <span class="feature-num">02</span>
            <span class="feature-icon">◈</span>
            <div class="feature-title">Pago Seguro</div>
            <p class="feature-desc">Integración nativa con Stripe. Precios calculados server-side. Tu tarjeta nunca toca nuestros servidores.</p>
        </div>
        <div class="feature-card reveal" style="transition-delay:0.2s">
            <span class="feature-num">03</span>
            <span class="feature-icon">⟳</span>
            <div class="feature-title">Actualizaciones</div>
            <p class="feature-desc">Acceso de por vida a todas las actualizaciones del módulo comprado. Sin suscripciones ocultas.</p>
        </div>
        <div class="feature-card reveal" style="transition-delay:0.3s">
            <span class="feature-num">04</span>
            <span class="feature-icon">▲</span>
            <div class="feature-title">Soporte Prioritario</div>
            <p class="feature-desc">Sistema de tickets integrado con respuesta directa del equipo de desarrollo. Sin intermediarios.</p>
        </div>
        <div class="feature-card reveal" style="transition-delay:0.1s">
            <span class="feature-num">05</span>
            <span class="feature-icon">◎</span>
            <div class="feature-title">Afiliados</div>
            <p class="feature-desc">Comparte tu link de referido. Gana el 10% de cada venta generada por tus referidos, sin límite.</p>
        </div>
        <div class="feature-card reveal" style="transition-delay:0.2s">
            <span class="feature-num">06</span>
            <span class="feature-icon">⊞</span>
            <div class="feature-title">Neural Market</div>
            <p class="feature-desc">Explora el catálogo en un canvas interactivo 3D. Cada producto es un nodo en la red.</p>
        </div>
    </div>
</section>

{{-- ── TIMELINE ────────────────────────────────────────────────── --}}
<section class="timeline-section" id="how-it-works">
    <div class="reveal" style="text-align:center;margin-bottom:80px;">
        <div class="section-label">> Protocol_Sequence</div>
        <h2 class="section-title">Cómo funciona</h2>
    </div>

    <div class="timeline">
        <div class="timeline-line">
            <div class="timeline-line-fill" id="timeline-fill"></div>
        </div>

        <div class="timeline-item reveal-left">
            <div class="timeline-dot">01</div>
            <div class="timeline-content">
                <div class="timeline-step">> Step_One</div>
                <div class="timeline-title-text">Crea tu identidad</div>
                <p class="timeline-desc">Regístrate en segundos. Verificación de email automática. Sin datos innecesarios — solo nombre, email y contraseña.</p>
            </div>
        </div>

        <div class="timeline-item reveal-left" style="transition-delay:0.15s">
            <div class="timeline-dot">02</div>
            <div class="timeline-content">
                <div class="timeline-step">> Step_Two</div>
                <div class="timeline-title-text">Explora el Neural Market</div>
                <p class="timeline-desc">Navega por el canvas de nodos. Haz clic en cualquier producto para ver sus detalles. Usa el scanner para filtrar por categoría, precio y nombre.</p>
            </div>
        </div>

        <div class="timeline-item reveal-left" style="transition-delay:0.3s">
            <div class="timeline-dot">03</div>
            <div class="timeline-content">
                <div class="timeline-step">> Step_Three</div>
                <div class="timeline-title-text">Compra con Stripe</div>
                <p class="timeline-desc">Añade al carrito y paga con tarjeta. El proceso es 100% seguro — Stripe procesa el pago, nosotros nunca tocamos los datos de tu tarjeta.</p>
            </div>
        </div>

        <div class="timeline-item reveal-left" style="transition-delay:0.45s">
            <div class="timeline-dot">04</div>
            <div class="timeline-content">
                <div class="timeline-step">> Step_Four</div>
                <div class="timeline-title-text">Activa tu licencia</div>
                <p class="timeline-desc">Recibes tu clave LAVA-XXXX-XXXX-XXXX instantáneamente en tu vault. Descarga el software y actívalo con un clic.</p>
            </div>
        </div>
    </div>
</section>

{{-- ── CTA FINAL ───────────────────────────────────────────────── --}}
<section class="final-cta reveal">
    <div class="final-cta-title">
        ¿Listo para<br>
        <span style="color:var(--orange)">empezar?</span>
    </div>
    <div class="final-cta-sub">> ACCESS_GRANTED // NO_WAITING</div>
    <a href="{{ route('products.index') }}" class="cta-btn-large">
        <span style="width:8px;height:8px;background:var(--orange);border-radius:50%;animation:blink 1.5s infinite;display:inline-block;"></span>
        Enter_Neural_Market
    </a>
</section>

{{-- ── FOOTER ──────────────────────────────────────────────────── --}}
<footer>
    <div class="footer-brand">LAVA<span>MARKET</span></div>
    <div class="footer-copy">© 2026 LAVA_MARKET — ALL RIGHTS RESERVED // NEURAL_NEXUS_v3.0</div>
</footer>

<script>
// ── CANVAS LAVA ───────────────────────────────────────────────────
(function() {
    const canvas = document.getElementById('lava-canvas');
    const ctx    = canvas.getContext('2d');
    let pts = [];

    function resize() {
        canvas.width  = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    window.addEventListener('resize', resize);
    resize();

    class Ball {
        constructor() { this.init(); }
        init() {
            this.x = Math.random() * canvas.width;
            this.y = Math.random() * canvas.height;
            this.r = Math.random() * 120 + 60;
            this.vx = (Math.random() - 0.5) * 1.2;
            this.vy = (Math.random() - 0.5) * 1.2;
            this.a  = Math.random() * Math.PI * 2;
            this.as = Math.random() * 0.015;
            this.c  = ['#ff3300','#ff6600','#cc2200','#ff9900'][Math.floor(Math.random() * 4)];
        }
        update() {
            this.a += this.as;
            this.x += this.vx + Math.sin(this.a) * 0.6;
            this.y += this.vy + Math.cos(this.a) * 0.6;
            this.cr = this.r + Math.sin(this.a) * 20;
            if (this.x > canvas.width + 150)  this.x = -150;
            if (this.x < -150) this.x = canvas.width + 150;
            if (this.y > canvas.height + 150) this.y = -150;
            if (this.y < -150) this.y = canvas.height + 150;
        }
        draw() {
            const g = ctx.createRadialGradient(this.x, this.y, 0, this.x, this.y, this.cr);
            g.addColorStop(0, this.c);
            g.addColorStop(1, 'transparent');
            ctx.beginPath();
            ctx.arc(this.x, this.y, this.cr, 0, Math.PI * 2);
            ctx.fillStyle = g;
            ctx.globalCompositeOperation = 'screen';
            ctx.fill();
            ctx.globalCompositeOperation = 'source-over';
        }
    }

    for (let i = 0; i < 18; i++) pts.push(new Ball());

    (function loop() {
        ctx.fillStyle = 'rgba(0,0,0,0.12)';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        pts.forEach(p => { p.update(); p.draw(); });
        requestAnimationFrame(loop);
    })();
})();

// ── PARALLAX ──────────────────────────────────────────────────────
window.addEventListener('scroll', () => {
    const bg = document.getElementById('parallax-bg');
    if (bg) bg.style.transform = `translateY(${window.scrollY * 0.3}px)`;
});

// ── SCROLL REVEAL ─────────────────────────────────────────────────
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('visible');
        }
    });
}, { threshold: 0.1 });

document.querySelectorAll('.reveal, .reveal-left, .reveal-right')
    .forEach(el => observer.observe(el));

// ── CONTADORES ANIMADOS ───────────────────────────────────────────
function animateCounter(el) {
    const target   = parseInt(el.dataset.target) || 0;
    const duration = 1800;
    const start    = performance.now();

    function update(now) {
        const elapsed  = now - start;
        const progress = Math.min(elapsed / duration, 1);
        // Easing out cubic
        const eased    = 1 - Math.pow(1 - progress, 3);
        el.textContent = Math.floor(eased * target);
        if (progress < 1) requestAnimationFrame(update);
        else el.textContent = target;
    }
    requestAnimationFrame(update);
}

const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            animateCounter(entry.target);
            counterObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.5 });

document.querySelectorAll('.counter').forEach(el => counterObserver.observe(el));

// ── TIMELINE FILL ─────────────────────────────────────────────────
const timelineFill = document.getElementById('timeline-fill');
if (timelineFill) {
    const tlObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    timelineFill.style.height = '100%';
                }, 300);
                tlObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    tlObserver.observe(timelineFill.parentElement);
}
</script>
</body>
</html>
