<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>GOD_MODE | LAVA_ADMIN</title>
    <link rel="stylesheet" href="{{ asset('css/user-terminal.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;900&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <style>
        :root { --red:#ff0000; --orange:#ff4d00; --green:#00ff00; --bg:#050505; }
        body { background:var(--bg); color:#eee; font-family:'Orbitron',monospace; margin:0; overflow-y:auto; }

        .admin-header { border-bottom:1px solid #1a1a1a; padding:14px 24px; display:flex; justify-content:space-between; align-items:center; background:#08080a; position:sticky; top:0; z-index:100; }
        .admin-header h1 { margin:0; font-size:14px; color:var(--red); letter-spacing:4px; }
        .admin-header span { color:var(--red); font-size:9px; letter-spacing:2px; }
        .nav-links { display:flex; gap:10px; align-items:center; }
        .nav-link { font-size:9px; color:#aaa; text-decoration:none; letter-spacing:2px; padding:5px 10px; border:1px solid #333; transition:all 0.2s; }
        .nav-link:hover { color:var(--orange); border-color:var(--orange); }

        .page { padding:20px; }

        /* KPI GRID */
        .kpi-grid { display:grid; grid-template-columns:repeat(5,1fr); gap:14px; margin-bottom:20px; }
        .kpi-box { border:1px solid #1a1a1a; padding:16px; background:#0a0a0a; position:relative; overflow:hidden; }
        .kpi-box::before { content:''; position:absolute; top:0; left:0; width:3px; height:100%; }
        .kpi-box.red::before   { background:var(--red); }
        .kpi-box.orange::before { background:var(--orange); }
        .kpi-box.green::before { background:var(--green); }
        .kpi-box.blue::before  { background:#00aaff; }
        .kpi-box.purple::before { background:#aa44ff; }
        .kpi-label { font-size:7px; color:#aaa; display:block; letter-spacing:3px; margin-bottom:6px; text-transform:uppercase; }
        .kpi-value { font-size:20px; color:#fff; font-family:'Orbitron'; display:block; }
        .kpi-sub   { font-size:8px; color:#888; margin-top:4px; letter-spacing:1px; }
        .kpi-growth-up   { color:var(--green); }
        .kpi-growth-down { color:var(--red); }

        /* CHARTS */
        .charts-grid { display:grid; grid-template-columns:2fr 1fr; gap:14px; margin-bottom:20px; }
        .chart-box { border:1px solid #1a1a1a; background:#0a0a0a; padding:20px; }
        .chart-title { font-size:9px; color:var(--orange); letter-spacing:3px; margin:0 0 16px; border-bottom:1px solid #111; padding-bottom:10px; }
        canvas { max-height:200px; }

        /* PANELS */
        .panels-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:20px; }
        .panel-box { border:1px solid #1a1a1a; background:#0a0a0a; padding:20px; }
        .panel-title { font-size:9px; color:var(--red); letter-spacing:3px; margin:0 0 14px; border-bottom:1px solid #111; padding-bottom:8px; }

        /* TABLES */
        .data-table { width:100%; border-collapse:collapse; font-size:10px; }
        .data-table th { color:var(--orange); border-bottom:1px solid #111; padding:7px 8px; text-align:left; font-size:7px; letter-spacing:3px; }
        .data-table td { padding:9px 8px; border-bottom:1px solid #1a1a1a; color:#888; }
        .data-table tr:hover td { color:#ccc; background:rgba(255,77,0,0.04); }

        /* TICKETS */
        .ticket-item { border-bottom:1px solid #0d0d0d; padding:12px 0; }
        .ticket-user { color:var(--orange); font-size:9px; }
        .ticket-msg { margin:6px 0; color:#888; font-size:10px; line-height:1.5; font-family:monospace; }
        .reply-input { width:100%; background:#000; border:1px solid #1a1a1a; color:#0f0; padding:7px; font-family:monospace; margin-top:6px; box-sizing:border-box; font-size:10px; }
        .reply-input:focus { border-color:var(--red); outline:none; }
        .btn-reply { background:var(--red); color:#fff; border:none; padding:4px 14px; cursor:pointer; margin-top:6px; font-family:'Orbitron'; font-size:8px; letter-spacing:2px; }

        /* AFILIADOS */
        .commission-badge { background:rgba(0,255,0,0.08); border:1px solid rgba(0,255,0,0.2); color:var(--green); padding:2px 8px; font-size:8px; letter-spacing:2px; }
        .btn-pay { background:none; border:1px solid var(--green); color:var(--green); padding:3px 10px; font-size:8px; cursor:pointer; font-family:'Orbitron'; letter-spacing:2px; }
        .btn-pay:hover { background:var(--green); color:#000; }

        /* LOG */
        .log-row { display:flex; justify-content:space-between; padding:7px 0; border-bottom:1px solid #0a0a0a; gap:12px; }
        .log-event { font-size:8px; letter-spacing:2px; }
        .log-desc { font-size:8px; color:#777; font-family:monospace; }
        .log-time { font-size:7px; color:#555; white-space:nowrap; }
        .ev-login { color:var(--green) !important; }
        .ev-fail  { color:var(--red) !important; }
        .ev-pass  { color:#ff9900 !important; }
        .ev-reg   { color:#00aaff !important; }
        .ev-order { color:var(--orange) !important; }

        .alert-success { background:rgba(0,255,0,0.04); border:1px solid rgba(0,255,0,0.2); color:var(--green); padding:10px 16px; margin-bottom:16px; font-size:9px; letter-spacing:2px; }

        /* TOP PRODUCTS */
        .product-bar { display:flex; align-items:center; gap:10px; margin-bottom:10px; }
        .product-name { font-size:9px; color:#bbb; width:140px; flex-shrink:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .bar-track { flex:1; height:4px; background:#222; }
        .bar-fill { height:100%; background:var(--orange); transition:width 0.6s ease; }
        .product-sales { font-size:8px; color:#888; width:40px; text-align:right; }
    </style>
</head>
<body>
<header class="admin-header">
    <div>
        <h1>LAVA_CORE_GOD_PANEL</h1>
        <span>AUTH_LEVEL: MAXIMUM_AUTHORITY</span>
    </div>
    <div class="nav-links">
        <a href="{{ route('admin.products.index') }}" class="nav-link">[ PRODUCTS ]</a>
        <a href="{{ route('admin.users.index') }}" class="nav-link">[ USERS ]</a>
        <a href="{{ route('admin.security') }}" class="nav-link" style="color:#ff0000;border-color:rgba(255,0,0,0.3);">[ SECURITY ]</a>
        <a href="{{ route('profile.edit') }}" class="nav-link">[ RETURN_TO_NODE ]</a>
    </div>
</header>

<div class="page">

    @if(session('success'))
        <div class="alert-success">>> {{ session('success') }}</div>
    @endif

    {{-- KPIs --}}
    <div class="kpi-grid">
        <div class="kpi-box green">
            <span class="kpi-label">NET_REVENUE_TOTAL</span>
            <span class="kpi-value">{{ number_format($kpis['total_revenue'], 2) }}€</span>
            <span class="kpi-sub">HOY: {{ number_format($kpis['sales_today'], 2) }}€</span>
        </div>
        <div class="kpi-box green">
            <span class="kpi-label">REVENUE_THIS_MONTH</span>
            <span class="kpi-value">{{ number_format($kpis['revenue_this_month'], 2) }}€</span>
            <span class="kpi-sub {{ $kpis['revenue_growth'] >= 0 ? 'kpi-growth-up' : 'kpi-growth-down' }}">
                {{ $kpis['revenue_growth'] >= 0 ? '+' : '' }}{{ $kpis['revenue_growth'] }}% vs mes anterior
            </span>
        </div>
        <div class="kpi-box blue">
            <span class="kpi-label">TOTAL_USERS</span>
            <span class="kpi-value">{{ $kpis['total_users'] }}</span>
            <span class="kpi-sub">NUEVOS HOY: {{ $kpis['new_users_today'] }}</span>
        </div>
        <div class="kpi-box orange">
            <span class="kpi-label">CONVERSION_RATE</span>
            <span class="kpi-value">{{ $kpis['conversion_rate'] }}%</span>
            <span class="kpi-sub">USERS QUE HAN COMPRADO</span>
        </div>
        <div class="kpi-box purple">
            <span class="kpi-label">PENDING_COMMISSIONS</span>
            <span class="kpi-value">{{ number_format($kpis['pending_commissions'], 2) }}€</span>
            <span class="kpi-sub">{{ $kpis['total_referrals'] }} REFERIDOS TOTALES</span>
        </div>
    </div>

    {{-- ── THREAT_INTELLIGENCE ──────────────────────────────────────── --}}
    <div style="border:1px solid #2a0000;background:#080808;padding:20px;margin-bottom:20px;">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;border-bottom:1px solid #1a1a1a;padding-bottom:12px;">
            <p style="font-size:9px;color:#ff3300;letter-spacing:4px;margin:0;font-family:'Orbitron';">> THREAT_INTELLIGENCE_PANEL</p>
            @if($securityAlerts['has_critical_alerts'])
                <span style="background:#ff0000;color:#fff;font-size:7px;letter-spacing:2px;padding:2px 8px;animation:blink 1s step-end infinite;">⚠ CRITICAL_ALERT_ACTIVE</span>
            @endif
        </div>
        <style>@keyframes blink { 0%,100%{opacity:1} 50%{opacity:0} }</style>

        {{-- Counters --}}
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px;">
            <div style="border:1px solid #1a1a1a;padding:12px;background:#0a0000;">
                <span style="font-size:7px;color:#888;display:block;letter-spacing:3px;margin-bottom:4px;">BLOCKED_IPS_TODAY</span>
                <span style="font-size:18px;color:#ff3300;font-family:'Orbitron';">{{ $securityAlerts['blocked_ips'] }}</span>
            </div>
            <div style="border:1px solid #1a1a1a;padding:12px;background:#0a0000;">
                <span style="font-size:7px;color:#888;display:block;letter-spacing:3px;margin-bottom:4px;">INJECTION_ATTEMPTS_WEEK</span>
                <span style="font-size:18px;color:#ff6600;font-family:'Orbitron';">{{ $securityAlerts['injection_attempts'] }}</span>
            </div>
            <div style="border:1px solid #1a1a1a;padding:12px;background:#0a0000;">
                <span style="font-size:7px;color:#888;display:block;letter-spacing:3px;margin-bottom:4px;">BOTS_DETECTED_TODAY</span>
                <span style="font-size:18px;color:#ffaa00;font-family:'Orbitron';">{{ $securityAlerts['bots_detected'] }}</span>
            </div>
            <div style="border:1px solid #1a1a1a;padding:12px;background:#0a0000;">
                <span style="font-size:7px;color:#888;display:block;letter-spacing:3px;margin-bottom:4px;">SUSPICIOUS_PWD_CHANGES</span>
                <span style="font-size:18px;color:#cc2200;font-family:'Orbitron';">{{ $securityAlerts['suspicious_password_changes'] }}</span>
            </div>
        </div>

        {{-- Login failures by IP --}}
        @if(!empty($securityAlerts['login_failed_by_ip']))
        <div>
            <p style="font-size:8px;color:#ff3300;letter-spacing:3px;margin:0 0 8px;">LOGIN_FAILURES_BY_IP — LAST_24H</p>
            <table style="width:100%;border-collapse:collapse;font-size:9px;">
                <thead>
                    <tr style="border-bottom:1px solid #1a1a1a;">
                        <th style="text-align:left;padding:4px 8px;color:#888;letter-spacing:2px;">IP_ADDRESS</th>
                        <th style="text-align:right;padding:4px 8px;color:#888;letter-spacing:2px;">ATTEMPTS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($securityAlerts['login_failed_by_ip'] as $entry)
                    <tr style="border-bottom:1px solid #0f0f0f;">
                        <td style="padding:4px 8px;color:#ff6600;font-family:'Orbitron';">{{ $entry['ip_address'] ?? 'N/A' }}</td>
                        <td style="padding:4px 8px;text-align:right;color:#fff;">{{ $entry['attempts'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <p style="font-size:8px;color:#333;letter-spacing:2px;">NO_LOGIN_FAILURES_IN_LAST_24H</p>
        @endif
    </div>

    {{-- GRÁFICAS --}}
    <div class="charts-grid">
        <div class="chart-box">
            <p class="chart-title">> REVENUE_STREAM — ÚLTIMOS 30 DÍAS</p>
            <canvas id="revenueChart"></canvas>
        </div>
        <div class="chart-box">
            <p class="chart-title">> TOP_PRODUCTS_BY_SALES</p>
            @php $maxSales = collect($topProducts)->max('sales') ?: 1; @endphp
            @forelse($topProducts as $p)
                <div class="product-bar">
                    <span class="product-name">{{ $p['name'] }}</span>
                    <div class="bar-track">
                        <div class="bar-fill" style="width:{{ round(($p['sales'] / $maxSales) * 100) }}%"></div>
                    </div>
                    <span class="product-sales">{{ $p['sales'] }} v.</span>
                </div>
            @empty
                <p style="color:#666;font-size:9px;letter-spacing:3px;">>> NO_SALES_DATA</p>
            @endforelse
        </div>
    </div>

    {{-- TICKETS + TRANSACCIONES --}}
    <div class="panels-grid">
        <div class="panel-box">
            <h2 class="panel-title">> INCOMING_SUPPORT_STREAMS</h2>
            @forelse($pendingTickets as $ticket)
                <div class="ticket-item">
                    <div style="display:flex;justify-content:space-between;">
                        <span class="ticket-user">{{ $ticket->user->name }} — #{{ $ticket->ticket_ref }}</span>
                        <span style="font-size:7px;color:{{ $ticket->priority==='critical'?'#f00':($ticket->priority==='high'?'#ff4d00':'#444') }}">
                            {{ strtoupper($ticket->priority) }}
                        </span>
                    </div>
                    <p class="ticket-msg">{{ Str::limit($ticket->ticketMessages->first()?->body ?? '', 100) }}</p>
                    <form action="{{ route('admin.tickets.reply', $ticket->id) }}" method="POST">
                        @csrf
                        <textarea name="admin_response" class="reply-input" placeholder="TYPE_RESPONSE..." rows="2"></textarea>
                        <button type="submit" class="btn-reply">TRANSMIT</button>
                    </form>
                </div>
            @empty
                <p style="color:#666;font-size:9px;letter-spacing:3px;">>> NO_PENDING_INCIDENTS</p>
            @endforelse
        </div>

        <div class="panel-box">
            <h2 class="panel-title">> RECENT_TRANSACTIONS</h2>
            <table class="data-table">
                <thead><tr><th>USER</th><th>PRODUCT</th><th>AMOUNT</th><th>STATUS</th></tr></thead>
                <tbody>
                    @foreach($recentOrders as $order)
                    <tr>
                        <td>{{ $order->user->name ?? 'N/A' }}</td>
                        <td style="font-size:8px;">{{ Str::limit($order->orderItems->first()?->product?->name ?? 'N/A', 18) }}</td>
                        <td style="color:#0f0;">{{ number_format($order->total ?? 0, 2) }}€</td>
                        <td style="font-size:7px;color:{{ $order->status==='completed'?'#0f0':($order->status==='pending'?'#f90':'#f00') }}">
                            {{ strtoupper($order->status) }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- AFILIADOS --}}
    <div class="panel-box" style="margin-bottom:20px;">
        <h2 class="panel-title">> AFFILIATE_COMMISSION_QUEUE</h2>
        @forelse($pendingCommissions as $c)
            <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #0d0d0d;">
                <div>
                    <div style="font-size:9px;color:var(--orange);">
                        {{ $c->referral?->referrer?->name ?? 'N/A' }} → refirió a {{ $c->referral?->referred?->name ?? 'N/A' }}
                    </div>
                    <div style="font-size:8px;color:#888;margin-top:3px;">
                        Producto: {{ $c->orderItem?->product?->name ?? 'N/A' }} —
                        Venta: {{ number_format($c->order_amount_snapshot ?? 0, 2) }}€ @
                        {{ $c->commission_rate }}%
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:12px;">
                    <span class="commission-badge">{{ number_format($c->commission_amount, 2) }}€</span>
                    <form action="{{ route('admin.commissions.pay', $c->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-pay">PAY</button>
                    </form>
                </div>
            </div>
        @empty
            <p style="color:#666;font-size:9px;letter-spacing:3px;">>> NO_PENDING_COMMISSIONS</p>
        @endforelse
    </div>

    {{-- SECURITY LOG --}}
    <div class="panel-box">
        <h2 class="panel-title">> SECURITY_EVENT_LOG</h2>
        @forelse($activityLogs as $log)
            <div class="log-row">
                <div style="flex:1;">
                    <div class="log-event
                        @if($log->event==='login') ev-login
                        @elseif($log->event==='login_failed') ev-fail
                        @elseif(str_contains($log->event,'password')) ev-pass
                        @elseif($log->event==='register') ev-reg
                        @elseif($log->event==='order_completed') ev-order
                        @endif">
                        {{ strtoupper($log->event) }}
                    </div>
                    <div class="log-desc">
                        {{ $log->description }}
                        @if($log->user) — <span style="color:#ff4d00;">{{ $log->user->name }}</span> @endif
                    </div>
                </div>
                <div class="log-time">{{ $log->created_at->format('Y.m.d H:i:s') }}</div>
            </div>
        @empty
            <p style="color:#666;font-size:9px;">>> NO_EVENTS_LOGGED</p>
        @endforelse
    </div>

</div>

<script>
// ── REVENUE CHART ─────────────────────────────────────────────────────────────
const revenueData = @json($revenueData);

new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: revenueData.map(d => d.label),
        datasets: [{
            label: 'Revenue (€)',
            data: revenueData.map(d => d.total),
            borderColor: '#ff4d00',
            backgroundColor: 'rgba(255,77,0,0.06)',
            borderWidth: 1.5,
            pointBackgroundColor: '#ff4d00',
            pointRadius: 2,
            tension: 0.3,
            fill: true,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#0a0a0a',
                borderColor: '#ff4d00',
                borderWidth: 1,
                titleColor: '#ff4d00',
                bodyColor: '#888',
                callbacks: {
                    label: ctx => ` ${ctx.parsed.y.toFixed(2)}€`
                }
            }
        },
        scales: {
            x: { grid: { color: '#1a1a1a' }, ticks: { color: '#777', font: { size: 8 } } },
            y: { grid: { color: '#1a1a1a' }, ticks: { color: '#777', font: { size: 8 }, callback: v => v + '€' } }
        }
    }
});
</script>
</body>
</html>
