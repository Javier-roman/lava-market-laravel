/**
 * NEXUS_UI // INTERFACE_LOGIC v2.0
 * ─────────────────────────────────────────────────────────────────────────────
 * Control de HUD, motor de partículas, filtrado de propiedad y eventos de UI.
 *
 * Cambios v2.0:
 *  - Evento 'checkout-btn' ahora monta la tarjeta de Stripe sin lanzar el pago.
 *  - Evento 'finalize-sale' llama a NexusPayment.execute() (flujo PaymentIntent).
 *  - Heartbeat de sesión cada 5 min, sin bloquear el hilo principal.
 *  - Separación clara entre lógica de canvas (nexus-core.js) y lógica de UI.
 * ─────────────────────────────────────────────────────────────────────────────
 */

const hud = document.getElementById('node-hud');

// ── HELPERS DE LAYOUT DE PARTÍCULAS ──────────────────────────────────────────

function generateDataLayout(product) {
    currentActiveProduct = product;

    const panel      = document.getElementById('info-panel');
    const descEl     = document.getElementById('p-desc');
    const categoryEl = document.getElementById('p-category');
    const buyBtn     = document.getElementById('add-to-cart');

    // Nuevo esquema: canvas_title, canvas_subtitle, body
    // Fallback al formato viejo [TITULO]/[SUB] si description existe (compatibilidad)
    let title    = 'UNNAMED_UNIT';
    let category = 'DATA_CORE';
    let cleanDesc = '';

    if (product.canvas_title || product.canvas_subtitle || product.body) {
        title    = product.canvas_title    || product.name || 'UNNAMED_UNIT';
        category = product.canvas_subtitle || 'DATA_CORE';
        cleanDesc = product.body
            ? product.body.split('\n').filter(l => l.trim()).map(l => '• ' + l.trim()).join('\n')
            : '';
    } else if (product.description) {
        // Compatibilidad con formato viejo [TITULO]/[SUB]
        product.description.split('\n').forEach(line => {
            if      (line.includes('[TITULO]')) title    = line.replace('[TITULO]', '').trim();
            else if (line.includes('[SUB]'))    category = line.replace('[SUB]', '').trim();
            else if (line.trim() && !line.includes('[')) cleanDesc += '• ' + line.trim() + '\n';
        });
    }

    descEl.innerText     = cleanDesc;
    categoryEl.innerText = category;
    panel.classList.add('active');

    // Estado del botón según propiedad
    const isOwned = window.USER_OWNED_IDS?.includes(product.id);

    if (isOwned) {
        buyBtn.innerText           = 'MODULE_ALREADY_INSTALLED';
        buyBtn.style.background    = '#333';
        buyBtn.style.color         = '#666';
        buyBtn.style.cursor        = 'not-allowed';
        buyBtn.disabled            = true;
        buyBtn.style.pointerEvents = 'none';
    } else {
        buyBtn.innerText           = 'INITIALIZE_PURCHASE_LINK';
        buyBtn.style.background    = '#ff4d00';
        buyBtn.style.color         = 'black';
        buyBtn.style.cursor        = 'pointer';
        buyBtn.disabled            = false;
        buyBtn.style.pointerEvents = 'auto';
    }

    buyBtn.dataset.processing = 'false';

    // Generar puntos para el motor de partículas
    const tCanvas = document.createElement('canvas');
    const tCtx    = tCanvas.getContext('2d');
    tCanvas.width  = window.innerWidth;
    tCanvas.height = window.innerHeight;

    tCtx.fillStyle    = 'white';
    tCtx.textBaseline = 'top';
    tCtx.font         = '900 70px Orbitron';
    tCtx.fillText(title, 100, tCanvas.height * 0.2);
    tCtx.font         = '900 50px Orbitron';
    tCtx.fillText(`${product.price}€`, 100, tCanvas.height * 0.2 + 90);

    return extractPoints(tCtx, tCanvas.width, tCanvas.height);
}

function extractPoints(ctx, w, h) {
    const imgData = ctx.getImageData(0, 0, w, h).data;
    const points  = [];
    for (let y = 0; y < h; y += 4) {
        for (let x = 0; x < w; x += 4) {
            if (imgData[(y * w + x) * 4 + 3] > 128) points.push({ x, y });
        }
    }
    return points.sort(() => Math.random() - 0.5);
}

function resetSystem() {
    state = 'CONSTELACIÓN';
    const panel = document.getElementById('info-panel');
    if (panel) panel.classList.remove('active');
    if (typeof particles !== 'undefined') particles.forEach(p => p.target = null);
    currentActiveProduct = null;
}

// ── INICIALIZACIÓN ────────────────────────────────────────────────────────────

function init() {
    const canvas = document.getElementById('nexus-canvas');
    if (!canvas) return;

    width  = canvas.width  = window.innerWidth;
    height = canvas.height = window.innerHeight;

    if (typeof loadCartFromSession === 'function') loadCartFromSession();

    if (typeof particles !== 'undefined' && typeof Particle === 'function') {
        particles.length = 0;

        // Partículas adaptativas según capacidad del dispositivo
        const mem   = navigator.deviceMemory       || 4;
        const cores = navigator.hardwareConcurrency || 4;
        const count = (mem <= 2 || cores <= 2) ? 1500
                    : (mem <= 4 || cores <= 4) ? 4000
                    : (typeof PARTICLE_COUNT !== 'undefined' ? PARTICLE_COUNT : 8000);

        for (let i = 0; i < count; i++) particles.push(new Particle());
    }

    if (window.MARKET_DATA && typeof ProductNode === 'function') {
        const available = window.MARKET_DATA.filter(
            p => !window.USER_OWNED_IDS?.includes(p.id)
        );
        nodes = available.map(d => new ProductNode(d));
    }

    if (typeof animate === 'function') animate();
}

// ── GESTIÓN DE EVENTOS ────────────────────────────────────────────────────────

document.addEventListener('mousedown', (e) => {

    // 1. Clic en nodo del canvas (solo nodos visibles/filtrados)
    if (state !== 'RECONSTRUCCIÓN' && typeof nodes !== 'undefined') {
        const hit = nodes.find(n =>
            n.filtered !== false &&
            Math.hypot(n.pos.x - e.clientX, n.pos.y - e.clientY) < n.radius
        );
        if (hit) {
            state = 'RECONSTRUCCIÓN';
            const targets = generateDataLayout(hit.data);
            particles.forEach((p, i) => p.target = targets[i % targets.length]);
        }
    }

    const target = e.target;

    // 2. Cerrar panel de producto
    if (target.closest('#close-panel') || target.classList.contains('exit-button')) {
        resetSystem();
    }

    // 3. Añadir al carrito
    if (target.id === 'add-to-cart') {
        if (target.disabled || target.dataset.processing === 'true') return;

        if (!window.USER_LOGGED_IN) {
            target.innerText       = 'ACCESS_DENIED // LOGIN_REQUIRED';
            target.style.background = '#ff0000';
            setTimeout(() => (window.location.href = '/login'), 1200);
            return;
        }

        if (!currentActiveProduct) return;
        target.dataset.processing = 'true';

        if (cart.some(item => item.id === currentActiveProduct.id)) {
            target.innerText          = 'ALREADY_IN_STAGING_BUFFER';
            target.dataset.processing = 'false';
            return;
        }

        cart.push({ id: currentActiveProduct.id, name: currentActiveProduct.name, price: currentActiveProduct.price });
        saveCartToSession();
        updateCartCounter();

        target.innerText        = 'PRODUCT_STAGED';
        target.style.background = '#00ff00';
        target.style.color      = 'black';

        setTimeout(() => {
            target.innerText           = 'INITIALIZE_PURCHASE_LINK';
            target.style.background    = '#ff4d00';
            target.style.color         = 'black';
            target.dataset.processing  = 'false';
        }, 800);
    }

    // 4. Abrir carrito
    if (target.closest('#open-cart')) {
        renderCart();
        document.getElementById('cart-panel')?.classList.add('open');
    }

    // 5. Cerrar carrito
    if (target.id === 'close-cart' || target.closest('#close-cart')) {
        document.getElementById('cart-panel')?.classList.remove('open');
    }

    // 6. Botón "EXECUTE_SALE_PROTOCOL" → montar tarjeta Stripe
    if (target.id === 'checkout-btn') {
        if (cart.length === 0) return;

        target.style.display = 'none';
        const stripeContainer = document.getElementById('stripe-container');

        if (stripeContainer) {
            stripeContainer.classList.remove('hidden');
            stripeContainer.style.display = 'block';

            if (typeof NexusPayment !== 'undefined') {
                NexusPayment.mount('#card-element');
                stripeContainer.scrollIntoView({ behavior: 'smooth' });
            }
        }
    }

    // 7. Botón "CONFIRM_FINANCIAL_TRANSFER" → ejecutar pago real
    if (target.id === 'finalize-sale') {
        if (target.disabled || target.dataset.processing === 'true') return;
        if (typeof NexusPayment !== 'undefined') {
            NexusPayment.execute();
        }
    }
});

// ── HUD DE ESCANEO ────────────────────────────────────────────────────────────

window.addEventListener('mousemove', (e) => {
    if (state === 'RECONSTRUCCIÓN' || !hud || typeof nodes === 'undefined') return;

    const hover = nodes.find(n =>
        n.filtered !== false &&
        Math.hypot(n.pos.x - e.clientX, n.pos.y - e.clientY) < 60
    );

    if (hover) {
        // Nuevo esquema: usa canvas_title directamente
        // Fallback a description con formato viejo si existe
        let name = hover.data.canvas_title || hover.data.name || 'UNKNOWN_UNIT';
        if (!hover.data.canvas_title && hover.data.description) {
            const titleLine = hover.data.description.split('\n').find(l => l.includes('[TITULO]'));
            if (titleLine) name = titleLine.replace('[TITULO]', '').trim();
        }

        hud.innerText     = `>> ${name}`;
        hud.style.left    = (e.clientX + 20) + 'px';
        hud.style.top     = (e.clientY - 10) + 'px';
        hud.classList.add('active');
        document.body.style.cursor = 'pointer';
    } else {
        hud.classList.remove('active');
        document.body.style.cursor = 'default';
    }
});

// ── RESIZE ────────────────────────────────────────────────────────────────────

window.addEventListener('resize', () => {
    const canvas = document.getElementById('nexus-canvas');
    if (canvas) {
        width  = canvas.width  = window.innerWidth;
        height = canvas.height = window.innerHeight;
    }
});

// ── HEARTBEAT DE SESIÓN (cada 5 minutos) ─────────────────────────────────────

setInterval(async () => {
    if (!window.USER_LOGGED_IN) return;
    try {
        const res  = await fetch('/api/session-check');
        const data = await res.json();
        if (!data.authenticated) window.location.reload();
    } catch (_) {
        console.warn('NEXUS_CORE: Session_Ping_Lost');
    }
}, 300_000);

// ── ARRANQUE ──────────────────────────────────────────────────────────────────

window.onload = init;
