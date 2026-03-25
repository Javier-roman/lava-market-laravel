/**
 * LAVA_TERMINAL_CORE v2.0
 * Protocolo de Navegación Reforzado
 */

// Silenciador de errores global
window.state = window.state || { active: true, status: 'online' };

(function() {
    "use strict";

    window.TerminalUI = {
        // Usamos getters para asegurar que siempre buscamos los elementos actuales en el DOM
        get tabs() { return document.querySelectorAll('.sidebar-item[data-tab]'); },
        get sections() { return document.querySelectorAll('.content-section'); },
        get container() { return document.querySelector('.terminal-content'); },

        init() {
            try {
                const currentTabs = this.tabs;
                
                // Si el DOM no tiene los elementos necesarios, reintento
                if (currentTabs.length === 0) {
                    setTimeout(() => this.init(), 100);
                    return;
                }

                this.bindEvents();
                
                // Determinar pestaña inicial: prioridad a la que tenga .active en HTML o la primera [01]
                const activeTab = document.querySelector('.sidebar-item.active[data-tab]') || currentTabs[0];
                if (activeTab) {
                    this.switchTab(activeTab.getAttribute('data-tab'));
                }

                console.log("%c>> LAVA_CORE: SISTEMA_DE_NAVEGACION_ONLINE", "color: #ff4d00; font-weight: bold;");
            } catch (e) {
                console.error(">> LAVA_CORE: Fallo en secuencia de inicio:", e);
            }
        },

        bindEvents() {
            // Limpiamos y reasignamos para evitar duplicados si init se llama dos veces
            this.tabs.forEach(tab => {
                tab.onclick = null; // Reset
                tab.onclick = (e) => {
                    e.preventDefault();
                    const targetId = tab.getAttribute('data-tab');
                    if (targetId) this.switchTab(targetId);
                };
            });
        },

        switchTab(id) {
            try {
                const targetSection = document.getElementById(`section-${id}`);
                const targetNav = document.querySelector(`[data-tab="${id}"]`);

                if (!targetSection || !targetNav) {
                    console.warn(`>> LAVA_CORE: Nodo ${id} no encontrado.`);
                    return;
                }

                // 1. Desactivar todo (Secciones y Botones)
                this.sections.forEach(s => {
                    s.classList.remove('active');
                    s.style.display = 'none'; // Forzamos ocultación
                });

                this.tabs.forEach(t => {
                    t.classList.remove('active');
                });

                // 2. Activar objetivo
                targetNav.classList.add('active');
                targetSection.classList.add('active');
                
                // Usamos flex o block dependiendo de tu CSS, block es lo estándar
                targetSection.style.display = 'block';

                // 3. Reset de Scroll
                if (this.container) this.container.scrollTop = 0;

                console.log(`%c>> ACCESSING_NODE: ${id.toUpperCase()}`, "color: #ff4d00; font-size: 10px;");
            } catch (err) {
                console.error(">> LAVA_CORE: Error en conmutador de flujo:", err);
            }
        }
    };

    // Lanzamiento seguro
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => window.TerminalUI.init());
    } else {
        window.TerminalUI.init();
    }
})();