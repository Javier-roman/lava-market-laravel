/**
 * NEXUS_PAYMENTS_MODULE v2.0
 * ─────────────────────────────────────────────────────────────────────────────
 * FLUJO SEGURO CON STRIPE PAYMENT_INTENT
 *
 * ANTES (v1.x — INSEGURO):
 *   createPaymentMethod() → redirigir a /payment/success (SIN cobro real)
 *   → Cualquiera podía ir a /payment/success?product_id=X gratis.
 *
 * AHORA (v2.0 — SEGURO):
 *   1. POST /checkout/create-intent  → Backend crea PaymentIntent + órdenes 'pending'
 *   2. stripe.confirmCardPayment()   → Stripe cobra la tarjeta realmente
 *   3. Stripe envía webhook          → Backend completa órdenes vía StripeWebhookController
 *   4. Redirigir a /payment/success  → Solo vista de confirmación
 *
 * La clave pública viene del servidor (window.STRIPE_PUBLIC_KEY inyectado por Blade).
 * La clave secreta NUNCA abandona el backend.
 * ─────────────────────────────────────────────────────────────────────────────
 */

window.NexusPayment = {
    stripe:   null,
    card:     null,
    elements: null,

    /**
     * Inicializa Stripe con la clave pública inyectada por el servidor.
     * window.STRIPE_PUBLIC_KEY se define en products/index.blade.php.
     */
    init() {
        if (!window.Stripe || !window.STRIPE_PUBLIC_KEY) {
            console.error('NEXUS_PAYMENT: Stripe no disponible o clave pública no definida.');
            return;
        }

        this.stripe   = Stripe(window.STRIPE_PUBLIC_KEY);
        this.elements = this.stripe.elements();

        this.card = this.elements.create('card', {
            hidePostalCode: true,
            style: {
                base: {
                    color:           '#ffffff',
                    fontFamily:      '"Orbitron", monospace',
                    fontSize:        '14px',
                    '::placeholder': { color: 'rgba(255, 77, 0, 0.4)' },
                },
                invalid: {
                    color:     '#ff4d00',
                    iconColor: '#ff4d00',
                },
            },
        });
    },

    /**
     * Monta el elemento de tarjeta en el DOM.
     * Llama a init() si aún no se ha inicializado.
     */
    mount(containerId) {
        if (!this.card) this.init();

        const container = document.querySelector(containerId);
        if (!container) return;

        container.innerHTML = '';
        setTimeout(() => this.card?.mount(containerId), 150);
    },

    /**
     * FLUJO PRINCIPAL DE PAGO — 2 pasos:
     *   1. Pedir al backend el client_secret del PaymentIntent.
     *   2. Confirmar el pago con Stripe directamente (cobro real).
     */
    async execute() {
        const btn = document.getElementById('finalize-sale');
        if (!btn || !this.stripe) return;

        this._setButtonState(btn, 'processing');

        try {
            // ── PASO 1: Crear PaymentIntent en el backend ──────────────────
            const clientSecret = await this._createPaymentIntent(btn);
            if (!clientSecret) return; // El error ya fue manejado

            // ── PASO 2: Confirmar el pago con Stripe ───────────────────────
            this._setButtonState(btn, 'confirming');

            const { paymentIntent, error } = await this.stripe.confirmCardPayment(clientSecret, {
                payment_method: { card: this.card },
            });

            if (error) {
                this._showCardError(error.message);
                this._setButtonState(btn, 'error', 'RETRY_TRANSACTION');
                return;
            }

            if (paymentIntent.status === 'succeeded') {
                this._onSuccess(btn);
            } else {
                this._setButtonState(btn, 'error', `STATUS: ${paymentIntent.status.toUpperCase()}`);
            }

        } catch (err) {
            console.error('NEXUS_PAYMENT: Error inesperado:', err);
            this._setButtonState(btn, 'error', 'SYSTEM_FAILURE // RETRY');
        }
    },

    /**
     * PASO 1: Solicita al backend la creación del PaymentIntent.
     * El backend calcula el precio real (nunca confiamos en el frontend).
     *
     * @returns {string|null} client_secret o null si hubo error
     */
    async _createPaymentIntent(btn) {
        this._setButtonState(btn, 'intent', 'REQUESTING_PAYMENT_NODE...');

        // Preparar el carrito para enviarlo al backend
        const cartRaw = localStorage.getItem('NEXUS_CART_SESSION');
        const cart    = JSON.parse(cartRaw || '[]');

        if (cart.length === 0) {
            this._showCardError('BUFFER_EMPTY: Añade módulos al carrito antes de proceder.');
            this._setButtonState(btn, 'idle', 'CONFIRM_FINANCIAL_TRANSFER');
            return null;
        }

        // Obtener el token CSRF del meta tag inyectado por Blade
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        const response = await fetch('/checkout/create-intent', {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept':       'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify({ cart: cart.map(item => ({ id: item.id })) }),
        });

        const data = await response.json();

        if (!response.ok) {
            if (data.owned_ids) {
                // Limpiar automáticamente los productos duplicados del carrito
                const cleanCart = cart.filter(item => !data.owned_ids.includes(item.id));
                localStorage.setItem('NEXUS_CART_SESSION', JSON.stringify(cleanCart));

                const event = new CustomEvent('nexus:cart-updated');
                document.dispatchEvent(event);
            }

            this._showCardError(data.message || data.error || 'Error al inicializar el gateway.');
            this._setButtonState(btn, 'error', 'RETRY_TRANSACTION');
            return null;
        }

        // Actualizar el total mostrado si el backend lo devuelve
        const totalEl = document.getElementById('cart-total');
        if (totalEl && data.totalDisplay) {
            totalEl.innerText = data.totalDisplay;
        }

        return data.clientSecret;
    },

    /**
     * PASO 3: Pago confirmado. Limpiar buffer y redirigir.
     */
    _onSuccess(btn) {
        this._setButtonState(btn, 'success', 'TRANSFER_CONFIRMED // 200_OK');

        // Limpiar carrito local
        localStorage.removeItem('NEXUS_CART_SESSION');
        document.dispatchEvent(new CustomEvent('nexus:purchase-complete'));

        // Secuencia de mensajes de terminal antes de redirigir
        const log = [
            'ENCRYPTING_TRANSACTION_RECORD...',
            'BINDING_ASSETS_TO_NODE...',
            'DISPATCHING_INVOICE_PDF...',
            'PREPARING_SECURE_DELIVERY...',
            'REDIRECTING_TO_VAULT...',
        ];

        let i = 0;
        const ticker = setInterval(() => {
            if (i < log.length) {
                btn.innerText = log[i++];
            } else {
                clearInterval(ticker);
                window.location.href = '/payment/success';
            }
        }, 320);
    },

    // ── HELPERS DE UI ────────────────────────────────────────────────────────

    _setButtonState(btn, state, text) {
        const states = {
            processing:  { text: 'PROCESSING_TRANSACTION...',      opacity: '0.6', pointer: 'none',    disabled: true  },
            intent:      { text: text || 'CREATING_PAYMENT_NODE…', opacity: '0.6', pointer: 'none',    disabled: true  },
            confirming:  { text: 'SYNCHRONIZING_WITH_BANK_NODE…',  opacity: '0.6', pointer: 'none',    disabled: true  },
            success:     { text: text || 'TRANSFER_CONFIRMED',     opacity: '1',   pointer: 'none',    disabled: true  },
            error:       { text: text || 'RETRY_TRANSACTION',      opacity: '1',   pointer: 'auto',    disabled: false },
            idle:        { text: text || 'CONFIRM_FINANCIAL_TRANSFER', opacity: '1', pointer: 'auto', disabled: false },
        };

        const cfg = states[state] || states.idle;
        btn.innerText           = cfg.text;
        btn.style.opacity       = cfg.opacity;
        btn.style.pointerEvents = cfg.pointer;
        btn.disabled            = cfg.disabled;

        if (state === 'success') {
            btn.style.borderColor = '#00ff00';
            btn.style.color       = '#00ff00';
        } else if (state === 'error') {
            btn.style.borderColor = '#ff4d00';
            btn.style.color       = '#ff4d00';
        }
    },

    _showCardError(message) {
        const errEl = document.getElementById('card-errors');
        if (errEl) {
            errEl.innerText = `> ERROR: ${message}`;
            setTimeout(() => { errEl.innerText = ''; }, 6000);
        }
    },
};

// ── INICIALIZACIÓN ────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    window.NexusPayment.init();
});
