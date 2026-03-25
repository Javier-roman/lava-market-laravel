<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * LAVA_SECURITY_MONITOR
 * Panel exclusivo de monitorización de seguridad en tiempo real.
 */
class SecurityController extends Controller
{
    public function index(): \Illuminate\View\View
    {
        $now = now();

        // ── RESUMEN DE LAS ÚLTIMAS 24H ────────────────────────────
        $summary = [
            'login_ok'          => ActivityLog::where('event', 'login')->where('created_at', '>=', $now->copy()->subHours(24))->count(),
            'login_failed'      => ActivityLog::where('event', 'login_failed')->where('created_at', '>=', $now->copy()->subHours(24))->count(),
            'registros'         => ActivityLog::where('event', 'register')->where('created_at', '>=', $now->copy()->subHours(24))->count(),
            'bots'              => ActivityLog::where('event', 'bot_detected')->where('created_at', '>=', $now->copy()->subHours(24))->count(),
            'inyecciones'       => ActivityLog::where('event', 'injection_attempt')->where('created_at', '>=', $now->copy()->subHours(24))->count(),
            'ips_bloqueadas'    => ActivityLog::where('event', 'ip_blocked')->where('created_at', '>=', $now->copy()->subHours(24))->count(),
            'session_hijack'    => ActivityLog::where('event', 'session_hijack_detected')->where('created_at', '>=', $now->copy()->subHours(24))->count(),
            'licencias_check'   => ActivityLog::where('event', 'license_check')->where('created_at', '>=', $now->copy()->subHours(24))->count(),
        ];

        // hasCritical: injection_attempts or session_hijacks in the LAST 2 HOURS only
        $hasCritical = ActivityLog::whereIn('event', ['injection_attempt', 'session_hijack_detected'])
                ->where('created_at', '>=', $now->copy()->subHours(2))
                ->exists()
            || $summary['ips_bloqueadas'] > 0;

        // ── IPs ATACANTES (top 15, 7 días) ───────────────────────
        $attackerIps = ActivityLog::whereIn('event', [
                'login_failed', 'injection_attempt', 'ip_blocked',
                'bot_detected', 'session_hijack_detected'
            ])
            ->where('created_at', '>=', $now->copy()->subDays(7))
            ->whereNotNull('ip_address')
            ->selectRaw('ip_address, COUNT(*) as hits, MAX(created_at) as last_seen')
            ->groupBy('ip_address')
            ->orderByDesc('hits')
            ->limit(15)
            ->get();

        // ── TIMELINE DE EVENTOS (últimas 48h por hora) ────────────
        // Agrupación en PHP para compatibilidad MySQL y SQLite (tests)
        $timeline = ActivityLog::where('created_at', '>=', $now->copy()->subHours(48))
            ->select('created_at', 'event')
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn($log) => $log->created_at->format('Y-m-d H:00:00'));

        // ── LOG COMPLETO PAGINADO ─────────────────────────────────
        $logs = ActivityLog::with('user')
            ->latest()
            ->paginate(50);

        // ── INTENTOS DE INYECCIÓN ─────────────────────────────────
        $injections = ActivityLog::where('event', 'injection_attempt')
            ->with('user')
            ->latest()
            ->take(20)
            ->get();

        // ── SESIONES HIJACK ───────────────────────────────────────
        $hijacks = ActivityLog::where('event', 'session_hijack_detected')
            ->with('user')
            ->latest()
            ->take(20)
            ->get();

        // ── FUERZA BRUTA POR IP ───────────────────────────────────
        $bruteForceCandidates = ActivityLog::where('event', 'login_failed')
            ->where('created_at', '>=', $now->copy()->subHours(24))
            ->whereNotNull('ip_address')
            ->selectRaw('ip_address, COUNT(*) as attempts, MAX(created_at) as last_attempt')
            ->groupBy('ip_address')
            ->having('attempts', '>=', 3)
            ->orderByDesc('attempts')
            ->get();

        // ── ACTIVIDAD ADMIN ───────────────────────────────────────
        $adminActions = ActivityLog::whereIn('event', [
                'admin_role_changed', 'admin_user_deleted',
                'admin_product_created', 'admin_product_updated',
                'admin_product_deleted', 'admin_commission_paid',
            ])
            ->with('user')
            ->latest()
            ->take(30)
            ->get();

        // ── USUARIOS CON COMPORTAMIENTO SOSPECHOSO ────────────────
        $suspiciousUsers = ActivityLog::whereIn('event', [
                'session_hijack_detected', 'affiliate_fraud_suspected',
            ])
            ->where('created_at', '>=', $now->copy()->subDays(30))
            ->whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) as incidents')
            ->groupBy('user_id')
            ->orderByDesc('incidents')
            ->with('user:id,name,email')
            ->limit(10)
            ->get();

        // ── ACTIVIDAD POR EVENTO (7 días, para gráfica de barras) ─
        $eventBreakdown = ActivityLog::where('created_at', '>=', $now->copy()->subDays(7))
            ->selectRaw('event, COUNT(*) as total')
            ->groupBy('event')
            ->orderByDesc('total')
            ->get();

        return view('admin.security', compact(
            'summary', 'hasCritical',
            'attackerIps', 'timeline', 'logs',
            'injections', 'hijacks',
            'bruteForceCandidates', 'adminActions',
            'suspiciousUsers', 'eventBreakdown'
        ));
    }
}
