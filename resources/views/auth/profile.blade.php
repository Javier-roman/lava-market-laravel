<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TERMINAL_CORE | LAVA_MARKET</title>
    <link rel="stylesheet" href="{{ asset('css/user-terminal.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;900&display=swap" rel="stylesheet">
    {{-- Alpine.js v3 — reactividad sin F5 --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('terminalApp', () => ({

            // ── ESTADO PRINCIPAL ──────────────────────────────────────────
            activeTab: 'identity',
            displayTitle: '',
            isSubmitting: false,
            audioEnabled: false,
            systemTime: '--:--:--',
            sessionStart: Date.now(),
            tickets: @json($tickets),

            titles: {
                identity:   'IDENTITY_OVERWRITE',
                security:   'SECURITY_PROTOCOLS',
                vault:      'ASSET_VAULT',
                billing:    'BILLING_LOGS',
                support:    'SYSTEM_SUPPORT_REPORT',
                affiliates: 'AFFILIATE_PROGRAM',
                terminate:  'TERMINATE_NODE'
            },

            // ── TOAST SYSTEM ──────────────────────────────────────────────
            toast: { visible: false, message: '', type: 'success' },

            showToast(message, type = 'success') {
                this.toast = { visible: true, message, type };
                this.playBeep(type);
                setTimeout(() => { this.toast.visible = false; }, 4500);
            },

            // ── AUDIO (Web Audio API — sin archivos externos) ─────────────
            playBeep(type) {
                if (!this.audioEnabled) return;
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    const freqs = { success: 880, error: 220, warning: 440, type: 1200 };
                    osc.type = type === 'type' ? 'sine' : 'square';
                    osc.frequency.setValueAtTime(freqs[type] || 440, ctx.currentTime);
                    const vol = type === 'type' ? 0.03 : 0.07;
                    const dur = type === 'type' ? 0.04 : 0.14;
                    gain.gain.setValueAtTime(vol, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + dur);
                    osc.start(ctx.currentTime);
                    osc.stop(ctx.currentTime + dur);
                } catch(e) {}
            },

            // ── TYPEWRITER ────────────────────────────────────────────────
            typewrite(text) {
                this.displayTitle = '';
                let i = 0;
                const iv = setInterval(() => {
                    if (i < text.length) {
                        this.displayTitle += text[i++];
                        this.playBeep('type');
                    } else {
                        clearInterval(iv);
                    }
                }, 38);
            },

            // ── NAVEGACIÓN DE TABS ────────────────────────────────────────
            switchTab(tab) {
                this.activeTab = tab;
                this.typewrite(this.titles[tab]);
                this.playBeep('type');

                // Flash CRT al cambiar de tab
                this.$nextTick(() => {
                    const content = document.querySelector('.terminal-content');
                    if (content) {
                        content.scrollTop = 0;
                        content.classList.remove('tab-flash');
                        void content.offsetWidth; // reflow para reiniciar animación
                        content.classList.add('tab-flash');
                    }
                });
            },

            // ── FORMULARIOS ASYNC (sin F5) ────────────────────────────────
            async submitAsync(event, url) {
                const form = event.target;
                const fd   = new FormData(form);
                this.isSubmitting = true;

                try {
                    const res  = await fetch(url, {
                        method:  'POST',
                        headers: {
                            'Accept':       'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: fd
                    });
                    const data = await res.json();

                    if (res.ok) {
                        this.showToast(data.message || 'SYNC_COMPLETE', 'success');
                        // Si el servidor pide redirect (ej: email cambiado → verificación)
                        if (data.redirect) {
                            setTimeout(() => { window.location.href = data.redirect; }, 1500);
                        }
                    } else {
                        const msg = data.errors
                            ? Object.values(data.errors).flat().join('  |  ')
                            : (data.message || 'ERROR_DETECTED');
                        this.showToast(msg, 'error');
                    }
                } catch(e) {
                    this.showToast('CONNECTION_LOST_TO_CORE', 'error');
                }

                this.isSubmitting = false;
            },

            // ── TICKET ASYNC (envía y refresca la tabla sin recargar) ─────
            async submitTicket(event) {
                const form = event.target;
                const fd   = new FormData(form);
                this.isSubmitting = true;

                try {
                    const res  = await fetch('/support/store', {
                        method:  'POST',
                        headers: {
                            'Accept':       'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: fd
                    });
                    const data = await res.json();

                    if (res.ok) {
                        form.reset();
                        this.showToast(data.message || 'TICKET_INDEXED', 'success');
                        await this.refreshTickets();
                        setTimeout(() => this.switchTab('billing'), 1600);
                    } else {
                        const msg = data.errors
                            ? Object.values(data.errors).flat().join('  |  ')
                            : (data.message || 'VALIDATION_ERROR');
                        this.showToast(msg, 'error');
                    }
                } catch(e) {
                    this.showToast('CONNECTION_LOST_TO_CORE', 'error');
                }

                this.isSubmitting = false;
            },

            // ── POLLING DE TICKETS (cada 30s, actualiza sin F5) ──────────
            async refreshTickets() {
                try {
                    const res = await fetch('/api/my-tickets', {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.tickets = data.tickets;
                    }
                } catch(e) {}
            },

            startTicketPolling() {
                setInterval(() => this.refreshTickets(), 30000);
            },

            // ── RELOJ DEL SISTEMA ─────────────────────────────────────────
            startClock() {
                const tick = () => {
                    this.systemTime = new Date().toTimeString().slice(0, 8);
                };
                tick();
                setInterval(tick, 1000);
            },

            get sessionTimeFormatted() {
                const s   = Math.floor((Date.now() - this.sessionStart) / 1000);
                const m   = Math.floor(s / 60);
                const sec = s % 60;
                return String(m).padStart(2, '0') + ':' + String(sec).padStart(2, '0');
            },

            // ── HELPERS ───────────────────────────────────────────────────
            priorityColor(p) {
                return p === 'critical' ? '#ff0000' : p === 'high' ? '#ff4d00' : p === 'medium' ? '#ff9900' : '#444';
            },

            // ── INIT ──────────────────────────────────────────────────────
            init() {
                this.typewrite(this.titles[this.activeTab]);
                this.startClock();
                this.startTicketPolling();
            }
        }));
    });
    </script>
</head>
<body class="terminal-body" x-data="terminalApp()">

    {{-- Canvas de fondo --}}
    <canvas id="nexus-canvas" style="position:fixed;inset:0;z-index:0;pointer-events:none;"></canvas>

    {{-- ── TOAST SYSTEM ──────────────────────────────────────────────────── --}}
    <div x-show="toast.visible"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-300"
         x-transition:leave-end="opacity-0"
         :class="toast.type === 'error' ? 'toast-terminal toast-error' : 'toast-terminal toast-success'"
         style="display:none;">
        <span class="toast-prefix" x-text="toast.type === 'error' ? '>> SYSTEM_ERROR:' : '>> SYNC_OK:'"></span>
        <span x-text="toast.message" :class="{ 'glitch': toast.type === 'error' }"></span>
    </div>

    {{-- ── LAYOUT PRINCIPAL ───────────────────────────────────────────────── --}}
    <div class="terminal-layout">

        {{-- SIDEBAR --}}
        <aside class="terminal-sidebar">
            <div style="margin-bottom:2.5rem;">
                <h2 style="color:#ff4d00;font-size:17px;margin:0;letter-spacing:3px;">LAVA_CORE</h2>
                <p style="font-size:8px;color:#333;margin:4px 0 0;letter-spacing:2px;">V.3.0_REACTIVE_TERMINAL</p>
            </div>

            <a class="sidebar-item" :class="{ 'active': activeTab === 'identity' }"
               @click="switchTab('identity')">[ 01. IDENTITY_NODE ]</a>
            <a class="sidebar-item" :class="{ 'active': activeTab === 'security' }"
               @click="switchTab('security')">[ 02. ACCESS_SECURITY ]</a>
            <a class="sidebar-item" :class="{ 'active': activeTab === 'vault' }"
               @click="switchTab('vault')">[ 03. ASSET_VAULT ]</a>
            <a class="sidebar-item" :class="{ 'active': activeTab === 'billing' }"
               @click="switchTab('billing')">[ 04. BILLING_LOGS ]</a>
            <a class="sidebar-item" :class="{ 'active': activeTab === 'support' }"
               @click="switchTab('support')" style="color:#ff4d00;">[ 05. CORE_SUPPORT ]</a>
            <a class="sidebar-item" :class="{ 'active': activeTab === 'affiliates' }"
               @click="switchTab('affiliates')" style="color:#aa44ff;">[ 06. AFFILIATE_NODE ]</a>
            <a class="sidebar-item" :class="{ 'active': activeTab === 'terminate' }"
               @click="switchTab('terminate')" style="color:#611;">[ 07. TERMINATE_NODE ]</a>

            <div style="margin-top:auto;padding-top:2rem;border-top:1px solid rgba(255,77,0,0.1);">
                {{-- Toggle audio --}}
                <button @click="audioEnabled = !audioEnabled"
                        class="sidebar-item"
                        :style="audioEnabled ? 'color:#ff4d00;' : 'color:#333;'"
                        style="border:none;background:none;width:100%;text-align:left;cursor:pointer;font-size:9px;">
                    <span x-text="audioEnabled ? '[ AUDIO: ON ]' : '[ AUDIO: OFF ]'"></span>
                </button>

                <form action="{{ route('logout') }}" method="POST" id="logout-form" style="display:none;">@csrf</form>
                <a href="/" class="sidebar-item" style="color:#888;font-size:10px;">[ RETURN_TO_SURFACE ]</a>
                <a href="javascript:void(0)"
                   onclick="document.getElementById('logout-form').submit();"
                   class="sidebar-item" style="color:#ff4d00;font-size:9px;margin-top:6px;">
                    > LOGOUT_SESSION
                </a>
            </div>
        </aside>

        {{-- MAIN CONTENT --}}
        <main class="terminal-content">

            {{-- FLASH DE SESIÓN (verificación, email cambiado, etc.) --}}
            @if(session('status'))
                <div style="background:rgba(0,255,0,0.04);border:1px solid rgba(0,255,0,0.2);color:#00ff00;
                            padding:10px 16px;margin-bottom:1.5rem;font-size:9px;letter-spacing:2px;
                            font-family:'Orbitron',sans-serif;">
                    >> {{ session('status') }}
                </div>
            @endif

            {{-- TÍTULO CON TYPEWRITER --}}
            <div style="margin-bottom:2.5rem;min-height:50px;">
                <h1 class="terminal-title" style="border-bottom:1px solid rgba(255,77,0,0.3);padding-bottom:1rem;">
                    <span x-text="displayTitle"></span><span class="cursor-blink">_</span>
                </h1>
            </div>

            {{-- ─── SECCIÓN 01: IDENTITY ───────────────────────────────── --}}
            <section x-show="activeTab === 'identity'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display:none;">
                <form @submit.prevent="submitAsync($event, '{{ route('profile.update') }}')">
                    @csrf
                    <input type="hidden" name="_method" value="PUT">
                    <div class="form-group">
                        <label class="terminal-label">NODE_NAME</label>
                        <input type="text" name="name" value="{{ $user->name }}" class="terminal-input lava-focus" required>
                    </div>
                    <div class="form-group" style="margin-top:1.5rem;">
                        <label class="terminal-label">COMM_LINK (EMAIL)</label>
                        <input type="email" name="email" value="{{ $user->email }}" class="terminal-input lava-focus" required>
                    </div>
                    <button type="submit" class="btn-lava" :disabled="isSubmitting"
                            :class="{ 'btn-lava-loading': isSubmitting }"
                            x-text="isSubmitting ? 'SYNCING...' : 'EXECUTE_SYNC'">
                    </button>
                </form>
            </section>

            {{-- ─── SECCIÓN 02: SECURITY ──────────────────────────────── --}}
            <section x-show="activeTab === 'security'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display:none;">
                <form @submit.prevent="submitAsync($event, '{{ route('profile.password.update') }}')">
                    @csrf
                    <input type="hidden" name="_method" value="PUT">
                    <input type="text" name="username" value="{{ $user->email }}" style="display:none;" autocomplete="username">
                    <div class="form-group">
                        <label class="terminal-label">CURRENT_CIPHER</label>
                        <input type="password" name="current_password" autocomplete="current-password"
                               class="terminal-input lava-focus" placeholder="••••••••" required>
                    </div>
                    <div class="password-grid">
                        <div class="form-group">
                            <label class="terminal-label">NEW_KEY</label>
                            <input type="password" name="password" autocomplete="new-password"
                                   class="terminal-input lava-focus" required>
                        </div>
                        <div class="form-group">
                            <label class="terminal-label">CONFIRM_KEY</label>
                            <input type="password" name="password_confirmation" autocomplete="new-password"
                                   class="terminal-input lava-focus" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-lava" :disabled="isSubmitting"
                            x-text="isSubmitting ? 'UPDATING...' : 'UPDATE_HASH'">
                    </button>
                </form>
            </section>

            {{-- ─── SECCIÓN 03: VAULT ────────────────────────────────────── --}}
            <section x-show="activeTab === 'vault'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display:none;">
                <div class="assets-grid">
                    @forelse($payments->where('status','completed') as $order)
                        @foreach($order->orderItems as $orderItem)
                        @php $asset = $orderItem->product; $license = $orderItem->license; @endphp
                        @if($asset)
                        <div class="asset-card">
                            <span class="asset-id">ID_{{ $asset->id }}</span>
                            <h3 class="asset-name">{{ $asset->name }}</h3>
                            <p class="asset-category" style="font-size:9px;color:#ff4d00;margin:4px 0;">
                                CORE_MODULE
                            </p>
                            <p class="asset-status">STATUS: LICENSED_AND_ACTIVE</p>

                            {{-- CLAVE DE LICENCIA --}}
                            @if($license && $license->license_key)
                                <div style="margin-top:12px;border:1px solid rgba(170,68,255,0.3);padding:10px;background:rgba(170,68,255,0.03);">
                                    <div style="font-size:7px;color:#aa44ff;letter-spacing:3px;margin-bottom:6px;">LICENSE_KEY</div>
                                    <div style="font-family:monospace;font-size:11px;color:#aa44ff;letter-spacing:2px;word-break:break-all;">
                                        {{ $license->license_key }}
                                    </div>
                                    <div style="font-size:7px;color:#333;margin-top:6px;">
                                        ACTIVATED: {{ $license->activated_at ? $license->activated_at->format('Y.m.d') : 'N/A' }}
                                    </div>
                                </div>
                            @else
                                <div style="margin-top:8px;font-size:8px;color:#333;letter-spacing:2px;">> LICENSE_PENDING_GENERATION</div>
                            @endif

                            <div style="margin-top:8px;font-size:10px;color:#444;">
                                {{ number_format($orderItem->unit_price, 2) }}€ — LICENSED
                            </div>
                            <span class="btn-lava" style="font-size:9px;padding:5px 10px;display:inline-block;margin-top:10px;opacity:0.4;cursor:not-allowed;">
                                > DOWNLOAD_PENDING
                            </span>
                        </div>
                        @endif
                        @endforeach
                    @empty
                        <div class="terminal-alert">> NO_ASSETS_DETECTED_IN_BUFFER</div>
                    @endforelse
                </div>
            </section>

            {{-- ─── SECCIÓN 04: BILLING & TICKETS ─────────────────────── --}}
            <section x-show="activeTab === 'billing'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display:none;">

                {{-- Tabla de pagos (server-rendered, con paginación) --}}
                <table class="terminal-table" style="margin-bottom:40px;">
                    <thead>
                        <tr>
                            <th>TIMESTAMP</th>
                            <th>ORDER_ID</th>
                            <th>PRODUCT</th>
                            <th>AMOUNT</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $payment)
                            <tr>
                                <td>{{ $payment->created_at->format('Y.m.d H:i') }}</td>
                                <td>#{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</td>
                                <td style="color:#888;font-size:11px;">{{ $payment->orderItems->first()?->product?->name ?? 'N/A' }}</td>
                                <td>{{ number_format($payment->total ?? 0, 2) }}€</td>
                                <td>
                                    <span style="color: {{ $payment->status === 'completed' ? '#00ff00' : ($payment->status === 'pending' ? '#ff9900' : '#ff0000') }};">
                                        {{ strtoupper($payment->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="table-empty">>> NO_TRANSACTIONS_LOGGED</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payments->hasPages())
                    <div style="margin-bottom:2rem;">{{ $payments->links() }}</div>
                @endif

                {{-- Separador --}}
                <div class="section-divider">
                    <span>ACTIVE_INCIDENT_REPORTS</span>
                </div>

                {{-- Tickets — reactivos con Alpine (x-for) --}}
                <div style="margin-top:1.5rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                        <span style="font-size:9px;color:#444;letter-spacing:3px;">TICKET_HISTORY</span>
                        <button @click="refreshTickets()"
                                style="font-size:8px;color:#333;background:none;border:1px solid #222;padding:4px 10px;cursor:pointer;font-family:Orbitron,sans-serif;letter-spacing:2px;"
                                :class="{'refreshing': isSubmitting}">
                            > REFRESH_STREAM
                        </button>
                    </div>
                    <table class="terminal-table">
                        <thead>
                            <tr>
                                <th>TICKET_ID</th>
                                <th>SUBJECT</th>
                                <th>PRIORITY</th>
                                <th>STATUS</th>
                                <th>CORE_RESPONSE</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-if="tickets.length === 0">
                                <tr><td colspan="5" class="table-empty">>> NO_PENDING_TICKETS_IN_BUFFER</td></tr>
                            </template>
                            <template x-for="t in tickets" :key="t.id">
                                <tr>
                                    <td style="color:#ff4d00;" x-text="'#' + (t.ticket_ref || t.id)"></td>
                                    <td style="font-size:11px;" x-text="t.subject"></td>
                                    <td>
                                        <span :style="'color:' + priorityColor(t.priority)"
                                              x-text="t.priority.toUpperCase()"></span>
                                    </td>
                                    <td x-text="'[' + t.status.toUpperCase() + ']'"></td>
                                    <td style="max-width:250px;font-size:10px;">
                                        <span x-show="t.admin_response"
                                              style="color:#00ff00;font-style:italic;"
                                              x-text="'> ' + t.admin_response"></span>
                                        <span x-show="!t.admin_response"
                                              style="color:#333;">
                                            > PENDING_CORE_DECRYPTION...
                                        </span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    {{-- Indicador de polling --}}
                    <div style="margin-top:8px;font-size:8px;color:#222;text-align:right;letter-spacing:2px;">
                        AUTO_REFRESH: 30s // POLLING_ACTIVE
                    </div>
                </div>
            </section>

            {{-- ─── SECCIÓN 05: SUPPORT ────────────────────────────────── --}}
            <section x-show="activeTab === 'support'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display:none;">
                <form @submit.prevent="submitTicket($event)">
                    @csrf
                    <div style="position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden;">
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="terminal-label">SUBJECT_LINE</label>
                        <input type="text" name="subject" required class="terminal-input lava-focus"
                               placeholder="INCIDENT_TITLE">
                    </div>
                    <div class="form-group" style="margin-top:1.5rem;">
                        <label class="terminal-label">PRIORITY_LEVEL</label>
                        <select name="priority" class="terminal-input"
                                style="background:#000;color:#ff4d00;">
                            <option value="low">LOW_PRIORITY</option>
                            <option value="medium">MEDIUM_PRIORITY</option>
                            <option value="high">HIGH_PRIORITY</option>
                            <option value="critical">CRITICAL_LEVEL</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-top:1.5rem;">
                        <label class="terminal-label">LOG_MESSAGE_DATA</label>
                        <textarea name="message" rows="6" required
                                  class="terminal-input lava-focus"
                                  style="resize:vertical;"
                                  placeholder="DESCRIBE_ERROR_STAMP..."></textarea>
                    </div>
                    <button type="submit" class="btn-lava" :disabled="isSubmitting"
                            x-text="isSubmitting ? 'TRANSMITTING...' : 'INITIATE_REPORT_PROTOCOL'">
                    </button>
                    <p style="font-size:9px;color:#333;margin-top:12px;letter-spacing:2px;">
                        > TICKET_WILL_APPEAR_IN_BILLING_LOGS_AFTER_SUBMISSION
                    </p>
                </form>
            </section>

            {{-- ─── SECCIÓN 06: TERMINATE ──────────────────────────────── --}}
            <section x-show="activeTab === 'terminate'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display:none;">
                <div style="border:1px solid #ff3333;padding:1.5rem;margin-bottom:2rem;background:rgba(255,0,0,0.03);">
                    <p style="font-size:10px;color:#ff3333;letter-spacing:2px;margin:0;">
                        >> WARNING: ESTA_ACCIÓN_ES_IRREVERSIBLE. EL_NODO_SERÁ_ELIMINADO_DEL_SISTEMA.
                    </p>
                </div>
                {{-- Este form SÍ hace POST normal — acción destructiva, mejor con recarga --}}
                <form action="{{ route('profile.terminate') }}" method="POST">
                    @csrf @method('DELETE')
                    <div class="form-group">
                        <label class="terminal-label">CONFIRM_IDENTITY (EMAIL)</label>
                        <input type="email" name="confirm_email" autocomplete="username"
                               class="terminal-input lava-focus" required
                               placeholder="{{ $user->email }}">
                    </div>
                    <div class="form-group" style="margin-top:1.5rem;">
                        <label class="terminal-label">SECURE_PASSWORD</label>
                        <input type="password" name="current_password" autocomplete="current-password"
                               class="terminal-input lava-focus" required>
                    </div>
                    <button type="submit" class="btn-lava" style="background:#611;border:1px solid #ff3333;">
                        CONFIRM_DESTRUCTION
                    </button>
                </form>
            </section>

            {{-- AFFILIATE_NODE --}}
            <section x-show="activeTab === 'affiliates'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display:none;">

                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:2rem;">
                    <div style="border:1px solid rgba(170,68,255,0.2);padding:16px;">
                        <div style="font-size:7px;color:#aa44ff;letter-spacing:3px;margin-bottom:6px;">PENDING_EARNINGS</div>
                        <div style="font-size:22px;color:#fff;font-family:'Orbitron';">{{ number_format($affiliateSummary['pending_amount'], 2) }}€</div>
                    </div>
                    <div style="border:1px solid rgba(170,68,255,0.2);padding:16px;">
                        <div style="font-size:7px;color:#aa44ff;letter-spacing:3px;margin-bottom:6px;">TOTAL_REFERRALS</div>
                        <div style="font-size:22px;color:#fff;font-family:'Orbitron';">{{ $affiliateSummary['total_referrals'] }}</div>
                    </div>
                    <div style="border:1px solid rgba(170,68,255,0.2);padding:16px;">
                        <div style="font-size:7px;color:#aa44ff;letter-spacing:3px;margin-bottom:6px;">TOTAL_PAID_OUT</div>
                        <div style="font-size:22px;color:#fff;font-family:'Orbitron';">{{ number_format($affiliateSummary['total_paid'], 2) }}€</div>
                    </div>
                </div>

                <div style="border:1px solid rgba(170,68,255,0.3);padding:20px;margin-bottom:2rem;">
                    <div style="font-size:8px;color:#aa44ff;letter-spacing:3px;margin-bottom:10px;">>> YOUR_REFERRAL_LINK</div>
                    <div style="font-family:monospace;font-size:11px;color:#aa44ff;padding:10px;background:#000;border:1px solid rgba(170,68,255,0.2);word-break:break-all;">
                        {{ $affiliateSummary['referral_link'] }}
                    </div>
                    <p style="font-size:9px;color:#333;margin-top:10px;letter-spacing:1px;">
                        > CUANDO_ALGUIEN_SE_REGISTRE_CON_TU_LINK_Y_COMPRE_RECIBES_EL_10%
                    </p>
                </div>

                <div style="font-size:8px;color:#aa44ff;letter-spacing:3px;margin-bottom:12px;">>> COMMISSION_HISTORY</div>
                <table class="terminal-table">
                    <thead>
                        <tr><th>REFERRED</th><th>PRODUCT</th><th>SALE</th><th>COMMISSION</th><th>STATUS</th></tr>
                    </thead>
                    <tbody>
                        @forelse($affiliateSummary['commissions'] as $c)
                            <tr>
                                <td>{{ $c->referral?->referred?->name ?? 'N/A' }}</td>
                                <td style="font-size:9px;">{{ $c->orderItem?->product?->name ?? 'N/A' }}</td>
                                <td>{{ number_format($c->order_amount_snapshot ?? 0, 2) }}€</td>
                                <td style="color:#aa44ff;">+{{ number_format($c->commission_amount, 2) }}€</td>
                                <td style="font-size:8px;color:{{ $c->status === 'paid' ? '#00ff00' : '#aa44ff' }}">
                                    {{ strtoupper($c->status) }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="table-empty">>> NO_COMMISSIONS_YET — SHARE_YOUR_LINK</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

        </main>
    </div>

    {{-- ── STATUSBAR DEL SISTEMA (fijo abajo) ─────────────────────────────── --}}
    <div class="system-statusbar">
        <span class="sb-item">
            <span class="sb-dot"></span>
            NODE: {{ $user->name }}
        </span>
        <span class="sb-item">SYS_TIME: <span x-text="systemTime">--:--:--</span></span>
        <span class="sb-item">SESSION: <span x-text="sessionTimeFormatted">00:00</span></span>
        <span class="sb-item">IP: {{ request()->ip() }}</span>
        <span class="sb-item" style="color:#333;">LAVA_CORE_V3.0</span>
    </div>

    {{-- Canvas partículas de fondo (decorativo) --}}
    <script>
    (function(){
        const c = document.getElementById('nexus-canvas');
        if(!c) return;
        const ctx = c.getContext('2d');
        let pts = [];
        function resize(){ c.width = window.innerWidth; c.height = window.innerHeight; }
        resize();
        window.addEventListener('resize', resize);
        for(let i=0;i<60;i++){
            pts.push({
                x: Math.random()*window.innerWidth,
                y: Math.random()*window.innerHeight,
                vx:(Math.random()-.5)*.3,
                vy:(Math.random()-.5)*.3,
                a: Math.random()*.3+.05
            });
        }
        function draw(){
            ctx.clearRect(0,0,c.width,c.height);
            pts.forEach(p=>{
                p.x+=p.vx; p.y+=p.vy;
                if(p.x<0||p.x>c.width) p.vx*=-1;
                if(p.y<0||p.y>c.height) p.vy*=-1;
                ctx.beginPath();
                ctx.arc(p.x,p.y,1,0,Math.PI*2);
                ctx.fillStyle=`rgba(255,77,0,${p.a})`;
                ctx.fill();
            });
            requestAnimationFrame(draw);
        }
        draw();
    })();
    </script>

</body>
</html>
