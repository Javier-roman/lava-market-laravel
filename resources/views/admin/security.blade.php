<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SECURITY_CORE | LAVA_ADMIN</title>
    <link rel="stylesheet" href="{{ asset('css/user-terminal.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;900&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <style>
        :root { --red:#ff0000; --orange:#ff4d00; --green:#00ff00; --blue:#00aaff; --purple:#aa44ff; --bg:#050505; }
        * { box-sizing: border-box; }
        body { background:var(--bg); color:#eee; font-family:'Orbitron',monospace; margin:0; overflow-y:auto; }

        /* NAV */
        .admin-header { border-bottom:1px solid #1a1a1a; padding:14px 24px; display:flex; justify-content:space-between; align-items:center; background:#08080a; position:sticky; top:0; z-index:100; }
        .admin-header h1 { margin:0; font-size:14px; color:var(--red); letter-spacing:4px; }
        .admin-header span { color:var(--orange); font-size:9px; letter-spacing:2px; }
        .nav-links { display:flex; gap:10px; align-items:center; }
        .nav-link { font-size:9px; color:#aaa; text-decoration:none; letter-spacing:2px; padding:5px 10px; border:1px solid #333; transition:all 0.2s; }
        .nav-link:hover { color:var(--orange); border-color:var(--orange); }
        .nav-link.active { color:var(--red); border-color:var(--red); }

        /* CRITICAL ALERT BANNER */
        .critical-banner {
            background: rgba(255,0,0,0.06);
            border-bottom: 1px solid rgba(255,0,0,0.3);
            padding: 10px 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 9px;
            color: var(--red);
            letter-spacing: 3px;
        }
        .critical-pulse {
            width: 8px; height: 8px;
            background: var(--red);
            border-radius: 50%;
            animation: pulse-crit 1s ease infinite;
            flex-shrink: 0;
        }
        @keyframes pulse-crit { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:0.4;transform:scale(1.4)} }

        /* PAGE */
        .page { padding: 20px; }

        /* SUMMARY GRID */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .summary-card {
            border: 1px solid #1a1a1a;
            padding: 16px;
            background: #0a0a0a;
            position: relative;
            overflow: hidden;
        }
        .summary-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 3px; height: 100%;
        }
        .summary-card.ok::before     { background: var(--green); }
        .summary-card.warn::before   { background: var(--orange); }
        .summary-card.danger::before { background: var(--red); }
        .summary-card.info::before   { background: var(--blue); }
        .summary-card.neutral::before{ background: #333; }

        .sc-label { font-size:7px; color:#666; letter-spacing:3px; text-transform:uppercase; display:block; margin-bottom:6px; }
        .sc-value { font-size:28px; color:#fff; font-family:'Orbitron'; display:block; }
        .sc-sub   { font-size:7px; color:#444; margin-top:4px; letter-spacing:1px; display:block; }

        /* PANELS */
        .panels-grid     { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:20px; }
        .panels-grid-3   { display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px; margin-bottom:20px; }
        .panel           { border:1px solid #1a1a1a; background:#0a0a0a; padding:20px; }
        .panel-full      { border:1px solid #1a1a1a; background:#0a0a0a; padding:20px; margin-bottom:20px; }
        .panel-title     { font-size:9px; letter-spacing:3px; margin:0 0 16px; border-bottom:1px solid #111; padding-bottom:8px; }
        .pt-red    { color:var(--red); }
        .pt-orange { color:var(--orange); }
        .pt-green  { color:var(--green); }
        .pt-blue   { color:var(--blue); }
        .pt-purple { color:var(--purple); }

        /* TABLES */
        .sec-table { width:100%; border-collapse:collapse; font-size:10px; }
        .sec-table th { color:var(--orange); border-bottom:1px solid #111; padding:7px 8px; text-align:left; font-size:7px; letter-spacing:3px; }
        .sec-table td { padding:8px; border-bottom:1px solid #0d0d0d; color:#888; }
        .sec-table tr:hover td { background:rgba(255,77,0,0.02); color:#bbb; }
        .empty-msg { color:#333; font-size:9px; letter-spacing:3px; padding:20px 0; text-align:center; }

        /* BADGES */
        .badge {
            display:inline-block;
            padding:2px 8px;
            font-size:7px;
            letter-spacing:2px;
            border:1px solid;
        }
        .badge-red    { color:var(--red);    border-color:rgba(255,0,0,0.3);    background:rgba(255,0,0,0.05); }
        .badge-orange { color:var(--orange); border-color:rgba(255,77,0,0.3);   background:rgba(255,77,0,0.05); }
        .badge-green  { color:var(--green);  border-color:rgba(0,255,0,0.3);    background:rgba(0,255,0,0.05); }
        .badge-blue   { color:var(--blue);   border-color:rgba(0,170,255,0.3);  background:rgba(0,170,255,0.05); }
        .badge-purple { color:var(--purple); border-color:rgba(170,68,255,0.3); background:rgba(170,68,255,0.05); }
        .badge-gray   { color:#666;          border-color:#222;                 background:transparent; }

        /* EVENT COLORS */
        .ev-login          { color:var(--green); }
        .ev-login_failed   { color:var(--red); }
        .ev-register       { color:var(--blue); }
        .ev-injection      { color:var(--red); font-weight:bold; }
        .ev-ip_blocked     { color:var(--red); }
        .ev-bot            { color:var(--orange); }
        .ev-hijack         { color:var(--red); font-weight:bold; }
        .ev-password       { color:#ff9900; }
        .ev-order          { color:var(--green); }
        .ev-admin          { color:var(--purple); }
        .ev-affiliate      { color:var(--orange); }
        .ev-license        { color:var(--blue); }
        .ev-default        { color:#555; }

        /* PAGINATION */
        .pagination-wrap { margin-top:14px; display:flex; gap:6px; flex-wrap:wrap; }
        .pagination-wrap a, .pagination-wrap span {
            font-size:8px; padding:4px 8px; border:1px solid #222; color:#666;
            text-decoration:none; letter-spacing:1px; font-family:'Orbitron',sans-serif;
        }
        .pagination-wrap a:hover { border-color:var(--orange); color:var(--orange); }
        .pagination-wrap .active-page { border-color:var(--orange); color:var(--orange); }

        /* CHART */
        canvas { max-height:180px; }

        /* THREAT METER */
        .threat-meter { display:flex; flex-direction:column; gap:10px; }
        .threat-row { display:flex; align-items:center; gap:10px; }
        .threat-label { font-size:8px; color:#888; letter-spacing:2px; width:160px; flex-shrink:0; text-transform:uppercase; }
        .threat-bar-track { flex:1; height:4px; background:#111; }
        .threat-bar-fill { height:100%; transition:width 1s ease; }
        .threat-count { font-size:8px; color:#555; width:30px; text-align:right; flex-shrink:0; }
    </style>
</head>
<body>

{{-- HEADER --}}
<header class="admin-header">
    <div>
        <h1>LAVA_SECURITY_CORE</h1>
        <span>THREAT_MONITOR // REAL_TIME_ANALYSIS</span>
    </div>
    <div class="nav-links">
        <a href="{{ route('admin.dashboard') }}"      class="nav-link">[ DASHBOARD ]</a>
        <a href="{{ route('admin.products.index') }}" class="nav-link">[ PRODUCTS ]</a>
        <a href="{{ route('admin.users.index') }}"    class="nav-link">[ USERS ]</a>
        <a href="{{ route('admin.security') }}"       class="nav-link active">[ SECURITY ]</a>
        <a href="{{ route('profile.edit') }}"         class="nav-link" style="color:#555;">[ NODE ]</a>
    </div>
</header>

{{-- CRITICAL ALERT BANNER --}}
@if($hasCritical)
    <div class="critical-banner">
        <div class="critical-pulse"></div>
        >> CRITICAL_THREATS_DETECTED — ACTIVE_INCIDENTS_IN_LAST_2H — IMMEDIATE_REVIEW_REQUIRED
    </div>
@endif

<div class="page">

    @if(session('success'))
        <div style="background:rgba(0,255,0,0.04);border:1px solid rgba(0,255,0,0.2);color:var(--green);padding:10px 16px;margin-bottom:16px;font-size:9px;letter-spacing:2px;">>> {{ session('success') }}</div>
    @endif

    {{-- ── RESUMEN 24H ──────────────────────────────────────────── --}}
    <div style="font-size:8px;color:var(--orange);letter-spacing:3px;margin-bottom:12px;">> LAST_24H_SUMMARY</div>
    <div class="summary-grid">
        <div class="summary-card ok">
            <span class="sc-label">LOGINS_OK</span>
            <span class="sc-value">{{ $summary['login_ok'] }}</span>
            <span class="sc-sub">Accesos exitosos</span>
        </div>
        <div class="summary-card {{ $summary['login_failed'] > 10 ? 'danger' : ($summary['login_failed'] > 3 ? 'warn' : 'neutral') }}">
            <span class="sc-label">LOGIN_FAILED</span>
            <span class="sc-value" style="color:{{ $summary['login_failed'] > 0 ? 'var(--red)' : '#fff' }}">{{ $summary['login_failed'] }}</span>
            <span class="sc-sub">Intentos fallidos</span>
        </div>
        <div class="summary-card {{ $summary['inyecciones'] > 0 ? 'danger' : 'ok' }}">
            <span class="sc-label">INJECTION_ATTEMPTS</span>
            <span class="sc-value" style="color:{{ $summary['inyecciones'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ $summary['inyecciones'] }}</span>
            <span class="sc-sub">SQLi / XSS detectados</span>
        </div>
        <div class="summary-card {{ $summary['session_hijack'] > 0 ? 'danger' : 'ok' }}">
            <span class="sc-label">SESSION_HIJACK</span>
            <span class="sc-value" style="color:{{ $summary['session_hijack'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ $summary['session_hijack'] }}</span>
            <span class="sc-sub">Violaciones de sesión</span>
        </div>
    </div>

    <div class="summary-grid">
        <div class="summary-card {{ $summary['bots'] > 0 ? 'warn' : 'neutral' }}">
            <span class="sc-label">BOTS_DETECTED</span>
            <span class="sc-value" style="color:{{ $summary['bots'] > 0 ? 'var(--orange)' : '#fff' }}">{{ $summary['bots'] }}</span>
            <span class="sc-sub">Honeypot activado</span>
        </div>
        <div class="summary-card {{ $summary['ips_bloqueadas'] > 0 ? 'warn' : 'ok' }}">
            <span class="sc-label">IPs_BLOQUEADAS</span>
            <span class="sc-value" style="color:{{ $summary['ips_bloqueadas'] > 0 ? 'var(--orange)' : 'var(--green)' }}">{{ $summary['ips_bloqueadas'] }}</span>
            <span class="sc-sub">Rate limit disparado</span>
        </div>
        <div class="summary-card info">
            <span class="sc-label">REGISTROS</span>
            <span class="sc-value">{{ $summary['registros'] }}</span>
            <span class="sc-sub">Nuevos nodos</span>
        </div>
        <div class="summary-card neutral">
            <span class="sc-label">LICENSE_CHECKS</span>
            <span class="sc-value">{{ $summary['licencias_check'] }}</span>
            <span class="sc-sub">Validaciones de clave</span>
        </div>
    </div>

    {{-- ── GRÁFICAS ─────────────────────────────────────────────── --}}
    <div class="panels-grid">
        <div class="panel">
            <h2 class="panel-title pt-orange">> EVENT_BREAKDOWN — 7 DÍAS</h2>
            <canvas id="eventChart"></canvas>
        </div>
        <div class="panel">
            <h2 class="panel-title pt-red">> THREAT_METER — VOLUMEN POR TIPO</h2>
            @php $maxEvents = $eventBreakdown->max('total') ?: 1; @endphp
            <div class="threat-meter">
                @foreach($eventBreakdown->take(8) as $ev)
                    @php
                        $pct = round(($ev->total / $maxEvents) * 100);
                        $color = match(true) {
                            in_array($ev->event, ['injection_attempt','session_hijack_detected','ip_blocked']) => 'var(--red)',
                            in_array($ev->event, ['login_failed','bot_detected','affiliate_fraud_suspected'])  => 'var(--orange)',
                            in_array($ev->event, ['login','order_completed'])                                  => 'var(--green)',
                            in_array($ev->event, ['register','license_check'])                                 => 'var(--blue)',
                            str_contains($ev->event, 'admin')                                                  => 'var(--purple)',
                            default                                                                             => '#444',
                        };
                    @endphp
                    <div class="threat-row">
                        <span class="threat-label">{{ strtoupper(str_replace('_', ' ', $ev->event)) }}</span>
                        <div class="threat-bar-track">
                            <div class="threat-bar-fill" style="width:{{ $pct }}%;background:{{ $color }};"></div>
                        </div>
                        <span class="threat-count">{{ $ev->total }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── IPs ATACANTES + FUERZA BRUTA ───────────────────────── --}}
    <div class="panels-grid">
        <div class="panel">
            <h2 class="panel-title pt-red">> TOP_ATTACKER_IPs — 7 DÍAS</h2>
            @if($attackerIps->isEmpty())
                <p class="empty-msg">>> NO_SUSPICIOUS_IPS_DETECTED</p>
            @else
            <table class="sec-table">
                <thead><tr><th>IP_ADDRESS</th><th>HITS</th><th>LAST_SEEN</th><th>STATUS</th></tr></thead>
                <tbody>
                    @foreach($attackerIps as $ip)
                    <tr>
                        <td style="font-family:monospace;color:var(--red);">{{ $ip->ip_address }}</td>
                        <td style="color:{{ $ip->hits >= 10 ? 'var(--red)' : 'var(--orange)' }};font-family:'Orbitron';">{{ $ip->hits }}</td>
                        <td style="font-size:8px;color:#444;">{{ \Carbon\Carbon::parse($ip->last_seen)->diffForHumans() }}</td>
                        <td>
                            @if($ip->hits >= 10)
                                <span class="badge badge-red">HIGH_RISK</span>
                            @elseif($ip->hits >= 5)
                                <span class="badge badge-orange">MEDIUM</span>
                            @else
                                <span class="badge badge-gray">LOW</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>

        <div class="panel">
            <h2 class="panel-title pt-red">> BRUTE_FORCE_CANDIDATES — 24H</h2>
            @if($bruteForceCandidates->isEmpty())
                <p class="empty-msg">>> NO_BRUTE_FORCE_DETECTED</p>
            @else
            <table class="sec-table">
                <thead><tr><th>IP</th><th>ATTEMPTS</th><th>LAST</th></tr></thead>
                <tbody>
                    @foreach($bruteForceCandidates as $bf)
                    <tr>
                        <td style="font-family:monospace;color:var(--red);">{{ $bf->ip_address }}</td>
                        <td style="color:var(--red);font-family:'Orbitron';">{{ $bf->attempts }}</td>
                        <td style="font-size:8px;color:#444;">{{ \Carbon\Carbon::parse($bf->last_attempt)->diffForHumans() }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>

    {{-- ── INYECCIONES + HIJACK ─────────────────────────────────── --}}
    <div class="panels-grid">
        <div class="panel">
            <h2 class="panel-title pt-red">> INJECTION_ATTEMPTS — ÚLTIMAS 20</h2>
            @if($injections->isEmpty())
                <p class="empty-msg">>> NO_INJECTION_ATTEMPTS_RECORDED</p>
            @else
            <table class="sec-table">
                <thead><tr><th>IP</th><th>PATH</th><th>WHEN</th></tr></thead>
                <tbody>
                    @foreach($injections as $inj)
                    <tr>
                        <td style="font-family:monospace;font-size:9px;color:var(--red);">{{ $inj->ip_address ?? 'N/A' }}</td>
                        <td style="font-size:9px;color:#888;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $inj->description }}">{{ Str::limit($inj->description, 40) }}</td>
                        <td style="font-size:8px;color:#444;">{{ $inj->created_at->diffForHumans() }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>

        <div class="panel">
            <h2 class="panel-title pt-red">> SESSION_HIJACK_ATTEMPTS — ÚLTIMAS 20</h2>
            @if($hijacks->isEmpty())
                <p class="empty-msg">>> NO_SESSION_VIOLATIONS_DETECTED</p>
            @else
            <table class="sec-table">
                <thead><tr><th>USER</th><th>IP</th><th>WHEN</th></tr></thead>
                <tbody>
                    @foreach($hijacks as $h)
                    <tr>
                        <td style="color:var(--orange);font-size:9px;">{{ $h->user->name ?? 'N/A' }}</td>
                        <td style="font-family:monospace;font-size:9px;">{{ $h->ip_address ?? 'N/A' }}</td>
                        <td style="font-size:8px;color:#444;">{{ $h->created_at->diffForHumans() }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>

    {{-- ── AUDIT TRAIL ADMIN + USUARIOS SOSPECHOSOS ───────────── --}}
    <div class="panels-grid">
        <div class="panel">
            <h2 class="panel-title pt-purple">> ADMIN_AUDIT_TRAIL — ÚLTIMAS 30</h2>
            @if($adminActions->isEmpty())
                <p class="empty-msg">>> NO_ADMIN_ACTIONS_LOGGED</p>
            @else
            <table class="sec-table">
                <thead><tr><th>ADMIN</th><th>ACTION</th><th>WHEN</th></tr></thead>
                <tbody>
                    @foreach($adminActions as $act)
                    <tr>
                        <td style="color:var(--purple);font-size:9px;">{{ $act->user->name ?? 'N/A' }}</td>
                        <td style="font-size:8px;color:#888;">{{ strtoupper(str_replace('_',' ',$act->event)) }}</td>
                        <td style="font-size:8px;color:#444;">{{ $act->created_at->diffForHumans() }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>

        <div class="panel">
            <h2 class="panel-title pt-orange">> SUSPICIOUS_USERS — 30 DÍAS</h2>
            @if($suspiciousUsers->isEmpty())
                <p class="empty-msg">>> NO_SUSPICIOUS_USER_ACTIVITY</p>
            @else
            <table class="sec-table">
                <thead><tr><th>USER</th><th>EMAIL</th><th>INCIDENTS</th></tr></thead>
                <tbody>
                    @foreach($suspiciousUsers as $su)
                    <tr>
                        <td style="color:var(--orange);font-size:9px;">{{ $su->user->name ?? 'N/A' }}</td>
                        <td style="font-size:9px;color:#666;">{{ $su->user->email ?? 'N/A' }}</td>
                        <td style="color:var(--red);font-family:'Orbitron';">{{ $su->incidents }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>

    {{-- ── LOG COMPLETO PAGINADO ─────────────────────────────────── --}}
    <div class="panel-full">
        <h2 class="panel-title pt-orange">> FULL_ACTIVITY_LOG — ALL_EVENTS</h2>
        <table class="sec-table">
            <thead>
                <tr>
                    <th>TIMESTAMP</th>
                    <th>EVENT</th>
                    <th>USER</th>
                    <th>IP</th>
                    <th>DESCRIPTION</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php
                        $evClass = match(true) {
                            $log->event === 'login'                       => 'ev-login',
                            $log->event === 'login_failed'                => 'ev-login_failed',
                            $log->event === 'register'                    => 'ev-register',
                            $log->event === 'injection_attempt'           => 'ev-injection',
                            $log->event === 'ip_blocked'                  => 'ev-ip_blocked',
                            $log->event === 'bot_detected'                => 'ev-bot',
                            $log->event === 'session_hijack_detected'     => 'ev-hijack',
                            str_contains($log->event, 'password')         => 'ev-password',
                            $log->event === 'order_completed'             => 'ev-order',
                            str_contains($log->event, 'admin')            => 'ev-admin',
                            str_contains($log->event, 'affiliate')        => 'ev-affiliate',
                            $log->event === 'license_check'               => 'ev-license',
                            default                                       => 'ev-default',
                        };
                    @endphp
                    <tr>
                        <td style="font-size:8px;color:#444;white-space:nowrap;">{{ $log->created_at->format('m.d H:i:s') }}</td>
                        <td><span class="{{ $evClass }}" style="font-size:8px;letter-spacing:1px;">{{ strtoupper($log->event) }}</span></td>
                        <td style="font-size:9px;color:#888;">{{ $log->user->name ?? '—' }}</td>
                        <td style="font-family:monospace;font-size:9px;color:#555;">{{ $log->ip_address ?? '—' }}</td>
                        <td style="font-size:9px;color:#555;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $log->description }}">{{ Str::limit($log->description, 60) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-msg">>> NO_EVENTS_IN_LOG</td></tr>
                @endforelse
            </tbody>
        </table>

        {{-- PAGINACIÓN --}}
        @if($logs->hasPages())
            <div class="pagination-wrap">
                @if($logs->onFirstPage())
                    <span>« PREV</span>
                @else
                    <a href="{{ $logs->previousPageUrl() }}">« PREV</a>
                @endif

                @foreach($logs->getUrlRange(max(1,$logs->currentPage()-2), min($logs->lastPage(),$logs->currentPage()+2)) as $page => $url)
                    @if($page == $logs->currentPage())
                        <span class="active-page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach

                @if($logs->hasMorePages())
                    <a href="{{ $logs->nextPageUrl() }}">NEXT »</a>
                @else
                    <span>NEXT »</span>
                @endif
            </div>
        @endif
    </div>

</div>

<script>
// ── EVENT BREAKDOWN CHART ────────────────────────────────────────
const evData = @json($eventBreakdown->take(10));

new Chart(document.getElementById('eventChart'), {
    type: 'bar',
    data: {
        labels: evData.map(e => e.event.toUpperCase().replace(/_/g,' ')),
        datasets: [{
            data: evData.map(e => e.total),
            backgroundColor: evData.map(e => {
                if (['injection_attempt','session_hijack_detected','ip_blocked'].includes(e.event)) return 'rgba(255,0,0,0.5)';
                if (['login_failed','bot_detected'].includes(e.event)) return 'rgba(255,77,0,0.5)';
                if (['login','order_completed'].includes(e.event)) return 'rgba(0,255,0,0.3)';
                if (e.event.includes('admin')) return 'rgba(170,68,255,0.5)';
                return 'rgba(255,77,0,0.2)';
            }),
            borderColor: evData.map(e => {
                if (['injection_attempt','session_hijack_detected','ip_blocked'].includes(e.event)) return '#ff0000';
                if (['login_failed','bot_detected'].includes(e.event)) return '#ff4d00';
                if (['login','order_completed'].includes(e.event)) return '#00ff00';
                if (e.event.includes('admin')) return '#aa44ff';
                return '#ff4d00';
            }),
            borderWidth: 1,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { display: false } },
        scales: {
            x: {
                grid: { color: '#0d0d0d' },
                ticks: { color: '#555', font: { size: 7, family: 'Orbitron' }, maxRotation: 45 }
            },
            y: {
                grid: { color: '#0d0d0d' },
                ticks: { color: '#555', font: { size: 8 } }
            }
        }
    }
});
</script>
</body>
</html>
