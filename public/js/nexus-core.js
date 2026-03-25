/**
 * NEXUS_CORE // LAVA_ENGINE
 * Física de partículas y renderizado de nodos.
 */
const canvas = document.getElementById('nexus-canvas');
const ctx = canvas.getContext('2d');
let width, height, nodes = [], particles = [];
let state = 'CONSTELACIÓN'; 
let tick = 0;
const PARTICLE_COUNT = 8000;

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

class ProductNode {
    constructor(data) {
        this.data     = data;
        this.pos      = { x: Math.random() * window.innerWidth, y: Math.random() * window.innerHeight };
        this.vel      = { x: (Math.random() - 0.5) * 1.2, y: (Math.random() - 0.5) * 1.2 };
        this.radius   = 40;
        this.filtered = true; // true = visible, false = dimmed
        this._opacity = 1;    // opacidad animada
    }
    update() {
        if (state === 'RECONSTRUCCIÓN') return;
        this.pos.x += this.vel.x; this.pos.y += this.vel.y;
        if (this.pos.x < 0 || this.pos.x > width) this.vel.x *= -1;
        if (this.pos.y < 0 || this.pos.y > height) this.vel.y *= -1;
        // Animar opacidad suavemente
        const target = this.filtered ? 1 : 0.08;
        this._opacity += (target - this._opacity) * 0.06;
    }
    draw() {
        ctx.globalAlpha = this._opacity;
        const r = this.filtered ? this.radius : this.radius * 0.5;
        const g = ctx.createRadialGradient(this.pos.x, this.pos.y, 0, this.pos.x, this.pos.y, r);
        if (this.filtered) {
            g.addColorStop(0, '#fff'); g.addColorStop(0.2, '#ff4d00'); g.addColorStop(1, 'transparent');
        } else {
            g.addColorStop(0, '#ff4d00'); g.addColorStop(1, 'transparent');
        }
        ctx.fillStyle = g;
        ctx.beginPath(); ctx.arc(this.pos.x, this.pos.y, r, 0, Math.PI * 2); ctx.fill();
        ctx.globalAlpha = 1;
    }
}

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