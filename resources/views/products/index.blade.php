<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>LAVA_CORE // NEURAL_NEXUS</title>

    {{-- Stripe JS — cargado desde sus servidores oficiales --}}
    <script src="https://js.stripe.com/v3/"></script>
    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="{{ asset('css/nexus.css') }}">
    <link rel="stylesheet" href="{{ asset('css/nexus-filter.css') }}">
</head>
<body class="bg-black overflow-hidden">

    <canvas id="nexus-canvas"></canvas>

    {{-- ── UI LAYER (HUD + NAV) ───────────────────────────────────────── --}}
    <div class="ui-layer fixed inset-0 z-50 pointer-events-none">
        <div id="node-hud" class="node-label-hud">IDENTIFYING_NODE...</div>

        <nav class="flex justify-between items-start w-full p-8 custom-nav">
            <div class="flex flex-col pointer-events-auto">
                <div class="system-id">SYSTEM_ID: NEURAL_NEXUS_v2.0</div>
                <div class="system-status">CORE_ACTIVE // PAYMENT_SECURE</div>
                <a href="{{ route('home') }}"
                   style="margin-top:10px;font-size:9px;color:#aaa;text-decoration:none;
                          letter-spacing:2px;font-family:'Orbitron',sans-serif;
                          border:1px solid #555;padding:5px 10px;display:inline-block;
                          transition:all 0.2s;width:fit-content;"
                   onmouseover="this.style.color='#ff4d00';this.style.borderColor='#ff4d00'"
                   onmouseout="this.style.color='#aaa';this.style.borderColor='#555'">
                    > RETURN_TO_SURFACE
                </a>
            </div>

            <div class="flex gap-4 pointer-events-auto">
                <div class="node-counter">
                    <span class="nodes-label">
                        NODES: <span class="nodes-count">{{ count($products) }}</span>
                    </span>
                </div>

                @auth
                <a href="{{ route('profile.edit') }}"
                   class="node-counter border-white/10 hover:border-[#ff4d00]/40 transition-colors no-underline">
                    <span class="nodes-label text-white/50 hover:text-[#ff4d00]">
                        [ TERMINAL_CORE ]
                    </span>
                </a>
                @if(Auth::user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}"
                   class="node-counter border-[#ff0000]/30 hover:bg-[#ff0000]/10 transition-colors no-underline animate-pulse">
                    <span class="nodes-label text-[#ff0000]">[ GOD_MODE ]</span>
                </a>
                @endif
                @endauth

                <div id="open-cart"
                     class="node-counter border-[#ff4d00]/30 cursor-pointer hover:bg-[#ff4d00]/10 transition-colors">
                    <span class="nodes-label">
                        CART_BUFFER: <span id="cart-count" class="text-[#ff4d00] font-bold">0</span>
                    </span>
                </div>
            </div>
        </nav>
    </div>

    {{-- ── PANEL DE INFORMACIÓN DEL PRODUCTO ─────────────────────────────── --}}
    <div id="info-panel"
         class="interactive transition-all flex flex-col p-6 z-60 pointer-events-none">
        <div class="flex justify-between items-start w-full">
            <span id="p-category" class="text-[#ff4d00] text-[9px] tracking-[0.3em]"></span>
            <button id="close-panel" class="exit-button pointer-events-auto">EXIT_NODE</button>
        </div>
        <p id="p-desc" class="text-[11px] text-gray-500 mt-4 leading-relaxed max-w-full"></p>

        <div class="mt-8 flex gap-4">
            <button id="add-to-cart"
                    class="pointer-events-auto px-6 py-2 bg-[#ff4d00] text-black text-[10px] font-black hover:bg-white transition-all shadow-[0_0_15px_rgba(255,77,0,0.4)]">
                INITIALIZE_PURCHASE_LINK
            </button>
        </div>
    </div>

    {{-- ── PANEL CARRITO ─────────────────────────────────────────────────── --}}
    <div id="cart-panel"
         class="fixed inset-y-0 right-0 w-full md:w-96 z-[200] bg-black/95 backdrop-blur-xl
                translate-x-full transition-transform duration-500 pointer-events-auto
                flex flex-col p-10 border-l border-[#ff4d00]/30">

        <div class="flex justify-between items-center border-b border-[#ff4d00]/20 pb-6">
            <div class="flex flex-col">
                <h2 class="text-[#ff4d00] text-xl font-black tracking-[0.3em]">CART_BUFFER</h2>
                <span class="text-[7px] text-white/30 tracking-[0.5em]">ACTIVE_STAGING_AREA</span>
            </div>
            <button id="close-cart" class="exit-button">RETURN</button>
        </div>

        <div id="cart-items"
             class="grow overflow-y-auto custom-scrollbar my-4 px-2 space-y-3">
        </div>

        <div class="cart-footer-static border-t border-[#ff4d00]/20 pt-4 bg-black/50">
            <div class="flex justify-between items-end mb-4">
                <span class="text-white/40 text-[9px] tracking-widest uppercase font-mono">
                    Total_Resources:
                </span>
                <span id="cart-total"
                      class="text-[#ff4d00] text-2xl font-black italic tracking-tighter">
                    0.00€
                </span>
            </div>

            @auth
                <button id="checkout-btn"
                        class="w-full bg-[#ff4d00] text-black font-black py-4 hover:bg-white
                               transition-all tracking-[0.4em] text-[10px] uppercase
                               shadow-[0_0_20px_rgba(255,77,0,0.2)]">
                    EXECUTE_SALE_PROTOCOL
                </button>
            @else
                <a href="{{ route('login') }}"
                   class="block text-center bg-white text-black font-black py-4
                          hover:bg-[#ff4d00] transition-all tracking-[0.4em] text-[10px] uppercase">
                    AUTH_REQUIRED // LOGIN_TO_PROCEED
                </a>
            @endauth

            {{-- Gateway de Pago Seguro --}}
            <div id="stripe-container" class="hidden mt-4 border-t border-[#ff4d00]/10 pt-4">
                <label class="text-[7px] text-[#ff4d00]/60 tracking-[0.4em] uppercase mb-2 block">
                    SECURE_PAYMENT_GATEWAY // STRIPE_v3
                </label>

                <div id="card-element"
                     class="p-3 bg-black/40 border border-[#ff4d00]/30
                            shadow-[inset_0_0_10px_rgba(255,77,0,0.1)]">
                </div>

                <div id="card-errors"
                     class="text-[#ff4d00] text-[8px] mt-2 font-mono min-h-[12px]">
                </div>

                <button id="finalize-sale"
                        class="mt-4 w-full border border-[#ff4d00] text-[#ff4d00] py-3
                               text-[9px] font-black hover:bg-[#ff4d00] hover:text-black
                               transition-all tracking-[0.3em] uppercase">
                    CONFIRM_FINANCIAL_TRANSFER
                </button>
            </div>
        </div>
    </div>

    {{-- ── DATA BRIDGE (Variables del servidor → JS) ─────────────────────── --}}
    {{--
        SEGURIDAD:
        - STRIPE_PUBLIC_KEY viene del servidor (config/services.php → .env)
          La clave secreta NUNCA llega al frontend.
        - MARKET_DATA y USER_OWNED_IDS vienen del ProductController.
    --}}
    <script>
        window.MARKET_DATA      = @json($products);
        window.USER_LOGGED_IN   = {{ Auth::check() ? 'true' : 'false' }};
        window.USER_OWNED_IDS   = @json($ownedIds ?? []);
        window.STRIPE_PUBLIC_KEY = "{{ config('services.stripe.key') }}";

        console.log('%cNEXUS_DATA_BRIDGE_v2.0 LOADED', 'color:#ff4d00; font-weight:bold;', {
            nodes:       window.MARKET_DATA.length,
            owned:       window.USER_OWNED_IDS.length,
            auth:        window.USER_LOGGED_IN,
            stripe_mode: window.STRIPE_PUBLIC_KEY?.startsWith('pk_live') ? 'LIVE' : 'TEST',
        });
    </script>

    {{-- Orden de carga: motor → carrito → pagos → UI/eventos --}}
    <script src="{{ asset('js/nexus-core.js') }}"></script>
    <script src="{{ asset('js/nexus-cart.js') }}"></script>
    <script src="{{ asset('js/nexus-payments.js') }}"></script>
    <script src="{{ asset('js/nexus-ui.js') }}"></script>
    <script src="{{ asset('js/nexus-filter.js') }}"></script>

</body>
</html>
