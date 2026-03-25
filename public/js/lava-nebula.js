/**
 * LAVA_NEBULA_ENGINE v6.0 // PERSISTENT_NEXUS_SYSTEM
 * - Partículas dinámicas para Título y Precio.
 * - Persistencia de datos mediante LocalStorage.
 * - Interfaz de usuario (UI) blindada contra refrescos (F5).
 */

const canvas = document.getElementById('nexus-canvas');
const ctx = canvas.getContext('2d');
let width, height, nodes = [], particles = [];
let state = 'CONSTELACIÓN'; 
let tick = 0;
let currentActiveProduct = null; 
let cart = []; 

const PARTICLE_COUNT = 8000; 

// --- CLASE PARTÍCULA ---
class Particle {
    constructor() {
        this.pos = { x: Math.random() * window.innerWidth, y: Math.random() * window.innerHeight };
        this.vel = { x: (Math.random() - 0.5) * 8, y: (Math.random() - 0.5) * 8 };
        this.acc = { x: 0, y: 0 };
        this.target = null;
        this.maxForce = 0.5; 
        this.maxSpeed = 10;  
        this.friction = 0.92;
        this.color = `rgba(255, ${Math.floor(Math.random() * 90 + 30)}, 0, ${Math.random() * 0.7 + 0.3})`;
    }

    applySteering() {
        if (!this.target) return;
        let desired = { x: this.target.x - this.pos.x, y: this.target.y - this.pos.y };
        let dist = Math.hypot(desired.x, desired.y);
        let speed = dist < 100 ? (dist / 100) * this.maxSpeed : this.maxSpeed;
        desired = { x: (desired.x / dist) * speed, y: (desired.y / dist) * speed };
        
        let steer = { x: desired.x - this.vel.x, y: desired.y - this.vel.y };
        this.acc.x += Math.min(Math.max(steer.x, -this.maxForce), this.maxForce);
        this.acc.y += Math.min(Math.max(steer.y, -this.maxForce), this.maxForce);
    }

    update() {
        if (state === 'RECONSTRUCCIÓN') this.applySteering();
        else {
            this.acc.x += (Math.random() - 0.5) * 0.3;
            this.acc.y += (Math.random() - 0.5) * 0.3;
        }
        this.vel.x += this.acc.x; this.vel.y += this.acc.y;
        this.vel.x *= this.friction; this.vel.y *= this.friction;
        this.pos.x += this.vel.x; this.pos.y += this.vel.y;
        this.acc.x = 0; this.acc.y = 0;
    }

    draw() {
        ctx.fillStyle = this.color;
        ctx.fillRect(this.pos.x, this.pos.y, 1.5, 1.5);
    }
}

// --- GESTIÓN DE SESIÓN (LOCALSTORAGE) ---
function saveCartToSession() {
    localStorage.setItem('NEXUS_CART_SESSION', JSON.stringify(cart));
}

function loadCartFromSession() {
    const saved = localStorage.getItem('NEXUS_CART_SESSION');
    if (saved) {
        cart = JSON.parse(saved);
        updateCartCounter();
    }
}

function updateCartCounter() {
    const counter = document.getElementById('cart-count');
    if (counter) counter.innerText = cart.length;
}

// --- MOTOR DE LAYOUT ---
function generateDataLayout(product) {
    currentActiveProduct = product; 

    const panel = document.getElementById('info-panel');
    const descEl = document.getElementById('p-desc');
    const categoryEl = document.getElementById('p-category');

    let cleanDesc = "";
    let category = "DATA_CORE";
    let title = "UNNAMED_UNIT";

    const lines = product.description.split('\n');
    lines.forEach(line => {
        if (line.includes('[TITULO]')) title = line.replace('[TITULO]', '').trim();
        else if (line.includes('[SUB]')) category = line.replace('[SUB]', '').trim();
        else if (line.trim() !== "" && !line.includes('[')) {
            cleanDesc += line.replace('+', '•').trim() + "\n";
        }
    });

    descEl.innerText = cleanDesc;
    categoryEl.innerText = category;
    panel.classList.add('active');

    const tCanvas = document.createElement('canvas');
    const tCtx = tCanvas.getContext('2d');
    tCanvas.width = width; tCanvas.height = height;
    tCtx.fillStyle = "white";
    tCtx.textBaseline = "top";

    tCtx.font = "900 70px Orbitron";
    tCtx.fillText(title, 100, height * 0.2);

    tCtx.font = "900 50px Orbitron";
    tCtx.fillText(`${product.price}€`, 100, height * 0.2 + 90);

    return extractPoints(tCtx);
}

function extractPoints(ctx) {
    const imgData = ctx.getImageData(0, 0, width, height).data;
    const points = [];
    for (let y = 0; y < height; y += 3) {
        for (let x = 0; x < width; x += 3) {
            if (imgData[(y * width + x) * 4 + 3] > 128) points.push({ x, y });
        }
    }
    return points.sort(() => Math.random() - 0.5);
}

// --- NODOS DE PRODUCTO ---
class ProductNode {
    constructor(data) {
        this.data = data;
        this.pos = { x: Math.random() * window.innerWidth, y: Math.random() * window.innerHeight };
        this.vel = { x: (Math.random() - 0.5) * 1.2, y: (Math.random() - 0.5) * 1.2 };
        this.radius = 40;
    }
    update() {
        if (state === 'RECONSTRUCCIÓN') return;
        this.pos.x += this.vel.x; this.pos.y += this.vel.y;
        if (this.pos.x < 0 || this.pos.x > width) this.vel.x *= -1;
        if (this.pos.y < 0 || this.pos.y > height) this.vel.y *= -1;
    }
    draw() {
        const g = ctx.createRadialGradient(this.pos.x, this.pos.y, 0, this.pos.x, this.pos.y, this.radius);
        g.addColorStop(0, '#fff'); g.addColorStop(0.2, '#ff4d00'); g.addColorStop(1, 'transparent');
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(this.pos.x, this.pos.y, this.radius, 0, Math.PI * 2); ctx.fill();
    }
}

// --- LOOP DE ANIMACIÓN ---
function animate() {
    tick++;
    ctx.fillStyle = 'rgba(0, 0, 0, 0.25)';
    ctx.fillRect(0, 0, width, height);

    if (state === 'CONSTELACIÓN') {
        for (let i = 0; i < nodes.length; i++) {
            for (let j = i + 1; j < nodes.length; j++) {
                const d = Math.hypot(nodes[i].pos.x - nodes[j].pos.x, nodes[i].pos.y - nodes[j].pos.y);
                if (d < 400) {
                    ctx.strokeStyle = `rgba(255, 77, 0, ${0.8 - d/400})`;
                    ctx.lineWidth = 0.5;
                    ctx.beginPath(); ctx.moveTo(nodes[i].pos.x, nodes[i].pos.y); ctx.lineTo(nodes[j].pos.x, nodes[j].pos.y); ctx.stroke();
                }
            }
            nodes[i].update(); nodes[i].draw();
        }
    }
    particles.forEach(p => { p.update(); p.draw(); });
    requestAnimationFrame(animate);
}

// --- EVENTOS DE INTERACCIÓN ---

window.addEventListener('mousedown', (e) => {
    if (state === 'RECONSTRUCCIÓN') return;
    const hit = nodes.find(n => Math.hypot(n.pos.x - e.clientX, n.pos.y - e.clientY) < n.radius);
    if (hit) {
        state = 'RECONSTRUCCIÓN';
        const targets = generateDataLayout(hit.data);
        particles.forEach((p, i) => p.target = targets[i % targets.length]);
    }
});

function resetSystem() {
    state = 'CONSTELACIÓN';
    document.getElementById('info-panel').classList.remove('active');
    particles.forEach(p => p.target = null);
    currentActiveProduct = null;
}

// Listener único para clics globales (Optimizado)
document.addEventListener('click', (e) => {
    // 1. Cerrar Panel de Producto
    if (e.target.closest('#close-panel')) {
        resetSystem();
    }
    // Modificamos el evento del botón add-to-cart
if (e.target.id === 'add-to-cart') {
    if (!window.USER_LOGGED_IN) {
        // Efecto de error de sistema
        e.target.innerText = "ACCESS_DENIED // LOGIN_REQUIRED";
        e.target.style.background = "#ff0000";
        setTimeout(() => {
            window.location.href = "/login"; // Redirigir al login
        }, 1500);
        return;
    }
    // ... resto de la lógica de añadir al carrito ...
}

    // 2. Añadir al Carrito
    if (e.target.id === 'add-to-cart') {
        if (currentActiveProduct) {
            cart.push({...currentActiveProduct}); // Clonamos para evitar referencias
            saveCartToSession();
            updateCartCounter();

            e.target.innerText = "PRODUCT_STAGED";
            e.target.style.background = "white";
            setTimeout(() => {
                e.target.innerText = "INITIALIZE_PURCHASE_LINK";
                e.target.style.background = "#ff4d00";
            }, 800);
        }
    }

    // 3. Abrir Carrito
    if (e.target.closest('#open-cart')) {
        renderCart();
        document.getElementById('cart-panel').classList.add('open');
    }

    // 4. Cerrar Carrito
    if (e.target.id === 'close-cart') {
        document.getElementById('cart-panel').classList.remove('open');
    }
});
// --- SISTEMA DE IDENTIFICACIÓN HUD ---

const hud = document.getElementById('node-hud');

window.addEventListener('mousemove', (e) => {
    if (state === 'RECONSTRUCCIÓN') {
        hud.classList.remove('active');
        return;
    }

    // Buscamos si el ratón está cerca de algún nodo (rango de 60px)
    const hoverNode = nodes.find(n => Math.hypot(n.pos.x - e.clientX, n.pos.y - e.clientY) < 60);

    if (hoverNode) {
        // Extraer el título del producto (usando la lógica de tu split de descripción)
        const titleLine = hoverNode.data.description.split('\n').find(l => l.includes('[TITULO]'));
        const name = titleLine ? titleLine.replace('[TITULO]', '').trim() : 'UNKNOWN_UNIT';

        hud.innerText = `>> ${name}`;
        hud.style.left = (e.clientX + 20) + 'px';
        hud.style.top = (e.clientY - 10) + 'px';
        hud.classList.add('active');
        
        // Cambiar cursor para indicar que es clicable
        document.body.style.cursor = 'pointer';
    } else {
        hud.classList.remove('active');
        document.body.style.cursor = 'default';
    }
});
// --- RENDERIZADO DEL CARRITO ---
function renderCart() {
    const container = document.getElementById('cart-items');
    const totalEl = document.getElementById('cart-total');
    container.innerHTML = "";
    let total = 0;

    if (cart.length === 0) {
        container.innerHTML = `<div class="text-white/20 text-[10px] tracking-widest text-center mt-20 italic">BUFFER_EMPTY // NO_DATA_FOUND</div>`;
        totalEl.innerText = "0.00€";
        return;
    }

    cart.forEach((item, index) => {
        total += parseFloat(item.price);
        const div = document.createElement('div');
        div.className = "cart-item";
        div.innerHTML = `
            <div class="item-info">
                <h4 class="uppercase">${item.name || 'UNKNOWN_UNIT'}</h4>
                <span class="font-mono font-bold">${item.price}€</span>
            </div>
            <button onclick="removeFromCart(${index})" class="remove-btn">[ REMOVE_DATA ]</button>
        `;
        container.appendChild(div);
    });

    totalEl.innerText = `${total.toFixed(2)}€`;
}

// Borrado con persistencia
window.removeFromCart = function(index) {
    cart.splice(index, 1);
    saveCartToSession();
    updateCartCounter();
    renderCart();
};

// --- INICIALIZACIÓN ---
function init() {
    width = canvas.width = window.innerWidth;
    height = canvas.height = window.innerHeight;
    
    // Cargar sesión antes de empezar
    loadCartFromSession();
    
    for(let i=0; i<PARTICLE_COUNT; i++) particles.push(new Particle());
    nodes = window.MARKET_DATA.map(d => new ProductNode(d));
    animate();
}

window.onload = init;