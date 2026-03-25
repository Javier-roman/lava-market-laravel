<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AffiliateCommission;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * LAVA_ANALYTICS_SERVICE
 *
 * Genera los datos para el dashboard de analíticas:
 * - Revenue por día (últimos 30 días)
 * - Productos más vendidos
 * - Crecimiento de usuarios
 * - Tasas de conversión
 * - Resumen de afiliados
 */
class AnalyticsService
{
    /**
     * Revenue por día — últimos 30 días.
     * Para el gráfico de líneas del dashboard.
     */
    public function revenueByDay(int $days = 30): array
    {
        $data = Order::where('status', 'completed')
            ->where('created_at', '>=', now()->subDays($days))
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total) as total'),
                DB::raw('COUNT(*) as orders')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        // Rellenar los días sin ventas con 0
        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $result[] = [
                'date'   => $date,
                'label'  => now()->subDays($i)->format('d/m'),
                'total'  => $data->has($date) ? (float) $data[$date]->total : 0,
                'orders' => $data->has($date) ? (int) $data[$date]->orders : 0,
            ];
        }

        return $result;
    }

    /**
     * Usuarios nuevos por día — últimos 30 días.
     */
    public function usersByDay(int $days = 30): array
    {
        $data = User::where('created_at', '>=', now()->subDays($days))
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $result[] = [
                'date'  => $date,
                'label' => now()->subDays($i)->format('d/m'),
                'total' => $data->has($date) ? (int) $data[$date]->total : 0,
            ];
        }

        return $result;
    }

    /**
     * Productos más vendidos (top 5).
     */
    public function topProducts(int $limit = 5): array
    {
        return OrderItem::select('product_id', DB::raw('COUNT(*) as sales'), DB::raw('SUM(unit_price) as revenue'))
            ->whereHas('order', fn($q) => $q->where('status', 'completed'))
            ->with('product:id,name,price')
            ->groupBy('product_id')
            ->orderByDesc('sales')
            ->limit($limit)
            ->get()
            ->map(fn($item) => [
                'name'    => $item->product->name ?? 'N/A',
                'sales'   => $item->sales,
                'revenue' => round($item->revenue, 2),
            ])
            ->toArray();
    }

    /**
     * KPIs globales del negocio.
     */
    public function kpis(): array
    {
        $today     = now()->toDateString();
        $thisMonth = now()->startOfMonth();
        $lastMonth = now()->subMonth()->startOfMonth();
        $lastMonthEnd = now()->subMonth()->endOfMonth();

        $revenueThisMonth = Order::where('status', 'completed')
            ->where('created_at', '>=', $thisMonth)->sum('total');

        $revenueLastMonth = Order::where('status', 'completed')
            ->whereBetween('created_at', [$lastMonth, $lastMonthEnd])->sum('total');

        $revenueGrowth = $revenueLastMonth > 0
            ? round((($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth) * 100, 1)
            : 100;

        $totalOrders    = Order::where('status', 'completed')->count();
        $totalRevenue   = Order::where('status', 'completed')->sum('total');
        $totalUsers     = User::count();
        $newUsersToday  = User::whereDate('created_at', $today)->count();
        $salesToday     = Order::where('status', 'completed')->whereDate('created_at', $today)->sum('total');
        $pendingCommissions = AffiliateCommission::where('status', 'pending')->sum('commission_amount');
        $totalReferrals = Referral::count();

        // Tasa de conversión: usuarios que han comprado / total usuarios
        $buyerCount     = User::whereHas('orders', fn($q) => $q->where('status', 'completed'))->count();
        $conversionRate = $totalUsers > 0 ? round(($buyerCount / $totalUsers) * 100, 1) : 0;

        return [
            'total_revenue'        => round($totalRevenue, 2),
            'revenue_this_month'   => round($revenueThisMonth, 2),
            'revenue_growth'       => $revenueGrowth,
            'total_orders'         => $totalOrders,
            'sales_today'          => round($salesToday, 2),
            'total_users'          => $totalUsers,
            'new_users_today'      => $newUsersToday,
            'conversion_rate'      => $conversionRate,
            'pending_commissions'  => round($pendingCommissions, 2),
            'total_referrals'      => $totalReferrals,
        ];
    }

    /**
     * Alertas de seguridad para el panel de Threat Intelligence.
     */
    public function securityAlerts(): array
    {
        $now = now();

        // Login failures in last 24h grouped by IP
        $loginFailedByIp = ActivityLog::where('event', 'login_failed')
            ->where('created_at', '>=', $now->copy()->subHours(24))
            ->selectRaw('ip_address, COUNT(*) as attempts')
            ->groupBy('ip_address')
            ->orderByDesc('attempts')
            ->get()
            ->toArray();

        // Blocked IPs in last 24h
        $blockedIps = ActivityLog::where('event', 'ip_blocked')
            ->where('created_at', '>=', $now->copy()->subHours(24))
            ->count();

        // Injection attempts this week
        $injectionAttempts = ActivityLog::where('event', 'injection_attempt')
            ->where('created_at', '>=', $now->copy()->subWeek())
            ->count();

        // Suspicious password changes (>3 in 7 days, per user)
        $suspiciousPasswordChanges = ActivityLog::where('event', 'password_changed')
            ->where('created_at', '>=', $now->copy()->subDays(7))
            ->selectRaw('user_id, COUNT(*) as changes')
            ->groupBy('user_id')
            ->having('changes', '>', 3)
            ->count();

        // Bots detected in last 24h
        $botsDetected = ActivityLog::where('event', 'bot_detected')
            ->where('created_at', '>=', $now->copy()->subHours(24))
            ->count();

        // Critical alert: injection_attempt or ip_blocked in last 2 hours
        $hasCriticalAlerts = ActivityLog::whereIn('event', ['injection_attempt', 'ip_blocked'])
            ->where('created_at', '>=', $now->copy()->subHours(2))
            ->exists();

        return [
            'login_failed_by_ip'          => $loginFailedByIp,
            'blocked_ips'                 => $blockedIps,
            'injection_attempts'          => $injectionAttempts,
            'suspicious_password_changes' => $suspiciousPasswordChanges,
            'bots_detected'               => $botsDetected,
            'has_critical_alerts'         => $hasCriticalAlerts,
        ];
    }
}
