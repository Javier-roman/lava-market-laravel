/**
 * NEXUS_FILTER // MARKET_SCANNER v1.0
 * ─────────────────────────────────────────────────────────────────────────────
 * Sistema de filtrado de nodos del canvas.
 *
 * Estrategia:
 *  - Cada ProductNode tiene `this.filtered` (bool). Si es false, se renderiza
 *    con opacidad reducida y sin hitbox de clic.
 *  - El filtro opera sobre window.MARKET_DATA en memoria — sin peticiones al servidor.
 *  - Soporta: búsqueda por texto, filtro por categoría, rango de precio, sort.
 * ─────────────────────────────────────────────────────────────────────────────
 */

const NexusFilter = (() => {

    // ── ESTADO ────────────────────────────────────────────────────────────────

    let state = {
        search:   '',
        category: 'ALL',
        priceMin: 0,
        priceMax: Infinity,
        sort:     'default',
        open:     false,
    };

    let categories     = [];
    let maxProductPrice = 0;

    // ── INICIALIZACIÓN ────────────────────────────────────────────────────────

    function init() {
        if (!window.MARKET_DATA || !window.MARKET_DATA.length) return;

        // Extraer categorías únicas de los productos
        const catSet = new Set();
        window.MARKET_DATA.forEach(p => {
            maxProductPrice = Math.max(maxProductPrice, p.price);
            // Nuevo esquema: canvas_subtitle es la categoría directamente
            let cat = 'OTHER';
            if (p.canvas_subtitle) {
                cat = p.canvas_subtitle.trim();
            } else if (p.description) {
                const subLine = p.description.split('\n').find(l => l.includes('[SUB]'));
                cat = subLine ? subLine.replace('[SUB]', '').trim() : (p.category || 'OTHER');
            } else if (p.category) {
                cat = p.category;
            }
            catSet.add(cat.toUpperCase());
            p._category = cat.toUpperCase(); // cachear categoría procesada
        });
        categories = ['ALL', ...Array.from(catSet).sort()];
        state.priceMax = maxProductPrice;

        buildUI();
        bindEvents();
    }

    // ── CONSTRUCCIÓN DE LA UI ─────────────────────────────────────────────────

    function buildUI() {
        const el = document.createElement('div');
        el.id = 'nexus-filter-system';
        el.innerHTML = `
            <!-- TOGGLE BUTTON -->
            <button id="filter-toggle" title="SCANNER">
                <span class="filter-icon">⊞</span>
                <span class="filter-label">SCANNER</span>
                <span id="filter-active-dot" class="filter-dot hidden"></span>
            </button>

            <!-- FILTER PANEL -->
            <div id="filter-panel" class="filter-panel collapsed">

                <div class="fp-header">
                    <span class="fp-title">> MARKET_SCANNER</span>
                    <span id="fp-count" class="fp-count">${window.MARKET_DATA.length} NODES</span>
                </div>

                <!-- BÚSQUEDA -->
                <div class="fp-section">
                    <label class="fp-label">SEARCH_NODE</label>
                    <div class="fp-search-wrap">
                        <span class="fp-search-icon">></span>
                        <input id="fp-search" type="text" class="fp-input"
                               placeholder="SCAN..." autocomplete="off" spellcheck="false">
                        <button id="fp-search-clear" class="fp-clear hidden">✕</button>
                    </div>
                </div>

                <!-- CATEGORÍAS -->
                <div class="fp-section">
                    <label class="fp-label">CATEGORY_FILTER</label>
                    <div id="fp-categories" class="fp-chips">
                        ${categories.map(c => `
                            <button class="fp-chip ${c === 'ALL' ? 'active' : ''}"
                                    data-cat="${c}">${c}</button>
                        `).join('')}
                    </div>
                </div>

                <!-- RANGO DE PRECIO -->
                <div class="fp-section">
                    <label class="fp-label">
                        PRICE_RANGE
                        <span id="fp-price-display" class="fp-price-val">
                            0€ — ${maxProductPrice.toFixed(0)}€
                        </span>
                    </label>
                    <div class="fp-range-wrap">
                        <input id="fp-price-min" type="range" class="fp-range"
                               min="0" max="${maxProductPrice}" step="1" value="0">
                        <input id="fp-price-max" type="range" class="fp-range"
                               min="0" max="${maxProductPrice}" step="1" value="${maxProductPrice}">
                    </div>
                </div>

                <!-- ORDENACIÓN -->
                <div class="fp-section">
                    <label class="fp-label">SORT_BY</label>
                    <div class="fp-sort-group">
                        <button class="fp-sort-btn active" data-sort="default">DEFAULT</button>
                        <button class="fp-sort-btn" data-sort="price_asc">PRICE ↑</button>
                        <button class="fp-sort-btn" data-sort="price_desc">PRICE ↓</button>
                        <button class="fp-sort-btn" data-sort="name_asc">A → Z</button>
                    </div>
                </div>

                <!-- RESET -->
                <button id="fp-reset" class="fp-reset">CLEAR_FILTERS</button>

            </div>

            <!-- LEYENDA DE NODOS (siempre visible cuando hay productos) -->
            <div id="nexus-legend" class="nexus-legend">
                <div class="legend-title">>> ACTIVE_NODES</div>
                <div id="legend-list" class="legend-list">
                    ${buildLegendItems(window.MARKET_DATA)}
                </div>
            </div>
        `;
        document.body.appendChild(el);
    }

    function buildLegendItems(products) {
        return products.map(p => {
            // Nuevo esquema: canvas_title directamente
            const name = p.canvas_title || (() => {
                if (!p.description) return p.name;
                const line = p.description.split('\n').find(l => l.includes('[TITULO]'));
                return line ? line.replace('[TITULO]', '').trim() : p.name;
            })();
            const owned = window.USER_OWNED_IDS?.includes(p.id);
            return `
                <div class="legend-item ${owned ? 'owned' : ''}"
                     data-id="${p.id}" title="${name}">
                    <span class="legend-dot ${owned ? 'dot-owned' : 'dot-active'}"></span>
                    <span class="legend-name">${name}</span>
                    <span class="legend-price">${parseFloat(p.price).toFixed(0)}€</span>
                </div>
            `;
        }).join('');
    }

    // ── EVENTOS ───────────────────────────────────────────────────────────────

    function bindEvents() {

        // Toggle panel
        document.getElementById('filter-toggle').addEventListener('click', () => {
            state.open = !state.open;
            const panel  = document.getElementById('filter-panel');
            const legend = document.getElementById('nexus-legend');
            panel.classList.toggle('collapsed', !state.open);
            legend.classList.toggle('legend-shifted', state.open);
        });

        // Búsqueda
        const searchInput = document.getElementById('fp-search');
        const clearBtn    = document.getElementById('fp-search-clear');

        searchInput.addEventListener('input', () => {
            state.search = searchInput.value.toLowerCase().trim();
            clearBtn.classList.toggle('hidden', !state.search);
            applyFilter();
        });

        clearBtn.addEventListener('click', () => {
            searchInput.value = '';
            state.search      = '';
            clearBtn.classList.add('hidden');
            applyFilter();
        });

        // Categorías
        document.getElementById('fp-categories').addEventListener('click', e => {
            const chip = e.target.closest('.fp-chip');
            if (!chip) return;
            document.querySelectorAll('.fp-chip').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            state.category = chip.dataset.cat;
            applyFilter();
        });

        // Precio
        const minRange    = document.getElementById('fp-price-min');
        const maxRange    = document.getElementById('fp-price-max');
        const priceDisp   = document.getElementById('fp-price-display');

        function updatePriceRange() {
            let min = parseFloat(minRange.value);
            let max = parseFloat(maxRange.value);
            if (min > max) { [min, max] = [max, min]; }
            state.priceMin = min;
            state.priceMax = max;
            priceDisp.textContent = `${min.toFixed(0)}€ — ${max.toFixed(0)}€`;
            applyFilter();
        }
        minRange.addEventListener('input', updatePriceRange);
        maxRange.addEventListener('input', updatePriceRange);

        // Sort
        document.querySelectorAll('.fp-sort-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.fp-sort-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                state.sort = btn.dataset.sort;
                applyFilter();
            });
        });

        // Reset
        document.getElementById('fp-reset').addEventListener('click', resetFilter);

        // Clic en leyenda → enfocar nodo
        document.getElementById('legend-list').addEventListener('click', e => {
            const item = e.target.closest('.legend-item');
            if (!item) return;
            const id   = parseInt(item.dataset.id);
            const node = (typeof nodes !== 'undefined') && nodes.find(n => n.data.id === id);
            if (node) focusNode(node);
        });
    }

    // ── LÓGICA DE FILTRADO ────────────────────────────────────────────────────

    function applyFilter() {
        if (typeof nodes === 'undefined') return;

        const hasFilter = state.search || state.category !== 'ALL'
            || state.priceMin > 0 || state.priceMax < maxProductPrice
            || state.sort !== 'default';

        // Actualizar dot indicador de filtro activo
        document.getElementById('filter-active-dot')?.classList.toggle('hidden', !hasFilter);

        let sorted = [...nodes];

        // Sort
        if (state.sort === 'price_asc')  sorted.sort((a, b) => a.data.price - b.data.price);
        if (state.sort === 'price_desc') sorted.sort((a, b) => b.data.price - a.data.price);
        if (state.sort === 'name_asc')   sorted.sort((a, b) => a.data.name.localeCompare(b.data.name));

        let matchCount = 0;

        sorted.forEach(node => {
            const p    = node.data;
            const name = p.name.toLowerCase();
            // Nuevo esquema: busca en canvas_title, canvas_subtitle y body
            const searchable = [
                p.canvas_title    || '',
                p.canvas_subtitle || '',
                p.body            || '',
                p.description     || '', // compatibilidad
            ].join(' ').toLowerCase();

            const matchSearch = !state.search
                || name.includes(state.search)
                || searchable.includes(state.search);

            const matchCat = state.category === 'ALL'
                || p._category === state.category;

            const matchPrice = p.price >= state.priceMin && p.price <= state.priceMax;

            node.filtered = matchSearch && matchCat && matchPrice;
            if (node.filtered) matchCount++;
        });

        // Actualizar contador
        document.getElementById('fp-count').textContent = `${matchCount} NODES`;

        // Actualizar leyenda
        updateLegend(sorted);
    }

    function updateLegend(sortedNodes) {
        const list = document.getElementById('legend-list');
        if (!list) return;

        list.innerHTML = sortedNodes.map(node => {
            const p    = node.data;
            const name = p.canvas_title || (() => {
                if (!p.description) return p.name;
                const line = p.description.split('\n').find(l => l.includes('[TITULO]'));
                return line ? line.replace('[TITULO]', '').trim() : p.name;
            })();
            const owned    = window.USER_OWNED_IDS?.includes(p.id);
            const dimmed   = !node.filtered;
            return `
                <div class="legend-item ${owned ? 'owned' : ''} ${dimmed ? 'dimmed' : ''}"
                     data-id="${p.id}" title="${name}">
                    <span class="legend-dot ${owned ? 'dot-owned' : 'dot-active'}"></span>
                    <span class="legend-name">${name}</span>
                    <span class="legend-price">${parseFloat(p.price).toFixed(0)}€</span>
                </div>
            `;
        }).join('');
    }

    function resetFilter() {
        state.search   = '';
        state.category = 'ALL';
        state.priceMin = 0;
        state.priceMax = maxProductPrice;
        state.sort     = 'default';

        document.getElementById('fp-search').value = '';
        document.getElementById('fp-search-clear').classList.add('hidden');
        document.querySelectorAll('.fp-chip').forEach(c =>
            c.classList.toggle('active', c.dataset.cat === 'ALL'));
        document.getElementById('fp-price-min').value = 0;
        document.getElementById('fp-price-max').value = maxProductPrice;
        document.getElementById('fp-price-display').textContent =
            `0€ — ${maxProductPrice.toFixed(0)}€`;
        document.querySelectorAll('.fp-sort-btn').forEach(b =>
            b.classList.toggle('active', b.dataset.sort === 'default'));
        document.getElementById('filter-active-dot')?.classList.add('hidden');
        document.getElementById('fp-count').textContent = `${window.MARKET_DATA.length} NODES`;

        if (typeof nodes !== 'undefined') {
            nodes.forEach(n => n.filtered = true);
            updateLegend(nodes);
        }
    }

    // ── FOCUS EN NODO DESDE LEYENDA ───────────────────────────────────────────

    function focusNode(node) {
        if (typeof state === 'undefined' || typeof particles === 'undefined') return;
        if (window._nexusState === 'RECONSTRUCCIÓN') return;

        // Simular clic en el nodo
        window._nexusState = 'RECONSTRUCCIÓN';
        if (typeof generateDataLayout === 'function') {
            const targets = generateDataLayout(node.data);
            particles.forEach((p, i) => p.target = targets[i % targets.length]);
        }

        // Cerrar panel si está abierto
        if (state.open) {
            state.open = false;
            document.getElementById('filter-panel').classList.add('collapsed');
        }
    }

    // ── API PÚBLICA ───────────────────────────────────────────────────────────

    return { init, applyFilter, resetFilter };

})();

// Arrancar cuando el DOM y los nodos estén listos
window.addEventListener('load', () => {
    // Pequeño delay para que nexus-core.js y nexus-ui.js hayan inicializado los nodos
    setTimeout(() => NexusFilter.init(), 300);
});
