/**
 * NEXUS_CART // BUFFER_MANAGEMENT v1.1
 * ─────────────────────────────────────────────────────────────
 * Gestiona el carrito persistido en localStorage.
 * Escucha 'nexus:cart-updated' para re-renderizar cuando
 * el backend detecta productos ya comprados y los elimina.
 * ─────────────────────────────────────────────────────────────
 */
let cart = [];

function saveCartToSession() {
    localStorage.setItem('NEXUS_CART_SESSION', JSON.stringify(cart));
}

function loadCartFromSession() {
    // Si el usuario no está autenticado, limpiar el buffer para
    // no mostrar el carrito de una sesión anterior.
    if (typeof window.USER_LOGGED_IN !== 'undefined' && !window.USER_LOGGED_IN) {
        localStorage.removeItem('NEXUS_CART_SESSION');
        cart = [];
        updateCartCounter();
        return;
    }

    const saved = localStorage.getItem('NEXUS_CART_SESSION');
    if (saved) {
        try {
            cart = JSON.parse(saved);
            updateCartCounter();
            renderCart();
        } catch (e) {
            cart = [];
        }
    }
}

function updateCartCounter() {
    const counter = document.getElementById('cart-count');
    if (counter) counter.innerText = cart.length;
}

function updateCartTotal() {
    const totalElement = document.getElementById('cart-total');
    if (!totalElement) return;
    const total = cart.reduce((sum, item) => sum + (parseFloat(item.price) || 0), 0);
    totalElement.innerText = total.toFixed(2) + '€';
}

function renderCart() {
    const container = document.getElementById('cart-items');
    if (!container) return;

    if (cart.length === 0) {
        container.innerHTML = `
            <div class="py-20 text-center text-white/20 uppercase tracking-[0.5em] text-[10px]">
                Buffer_Empty
            </div>`;
        updateCartTotal();
        return;
    }

    container.innerHTML = cart.map((item, index) => `
        <div class="cart-item-wrapper mb-4 border-b border-white/5 pb-4">
            <div class="flex justify-between items-center">
                <div class="flex flex-col">
                    <span class="text-[7px] text-[#ff4d00] opacity-50 tracking-widest mb-1">
                        DATA_NODE_0${index + 1}
                    </span>
                    <h3 class="text-white text-[14px] font-black uppercase tracking-tight">
                        ${item.name}
                    </h3>
                </div>
                <span class="text-[#ff4d00] font-mono text-lg font-bold">
                    ${parseFloat(item.price).toFixed(2)}€
                </span>
            </div>
            <button
                onclick="removeFromCart(${index})"
                class="mt-2 text-[8px] text-white/20 hover:text-red-500 transition-colors uppercase tracking-widest">
                [ Terminate_Link ]
            </button>
        </div>
    `).join('');

    updateCartTotal();
}

window.removeFromCart = function (index) {
    cart.splice(index, 1);
    saveCartToSession();
    updateCartCounter();
    renderCart();
};

// ── LISTENERS DE EVENTOS ──────────────────────────────────────────────────────

// Pago completado → vaciar carrito
document.addEventListener('nexus:purchase-complete', () => {
    cart = [];
    localStorage.removeItem('NEXUS_CART_SESSION');
    updateCartCounter();
    renderCart();
});

// El backend detectó duplicados y actualizó el localStorage
// (disparado desde nexus-payments.js cuando la ruta devuelve 422 owned_ids)
document.addEventListener('nexus:cart-updated', () => {
    const saved = localStorage.getItem('NEXUS_CART_SESSION');
    cart = saved ? JSON.parse(saved) : [];
    updateCartCounter();
    renderCart();
});

document.addEventListener('DOMContentLoaded', loadCartFromSession);
