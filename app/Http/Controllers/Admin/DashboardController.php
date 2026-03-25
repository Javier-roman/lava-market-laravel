<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AffiliateCommission;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\AnalyticsService;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    private TicketService    $ticketService;
    private AnalyticsService $analyticsService;

    public function __construct(TicketService $ticketService, AnalyticsService $analyticsService)
    {
        $this->ticketService    = $ticketService;
        $this->analyticsService = $analyticsService;
    }

    public function index(): \Illuminate\View\View
    {
        // KPIs básicos
        $stats = [
            'total_users'    => User::count(),
            'active_orders'  => Order::where('status', 'completed')->count(),
            'total_revenue'  => Order::where('status', 'completed')->sum('total'),
            'open_tickets'   => Ticket::where('status', 'open')->count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
        ];

        $recentOrders   = Order::with('user', 'orderItems.product')->latest()->take(10)->get();
        $pendingTickets = Ticket::with('user', 'ticketMessages')->where('status', 'open')->latest()->get();
        $activityLogs   = ActivityLog::with('user')->latest()->take(20)->get();

        // Analytics
        $kpis           = $this->analyticsService->kpis();
        $revenueData    = $this->analyticsService->revenueByDay(30);
        $usersData      = $this->analyticsService->usersByDay(30);
        $topProducts    = $this->analyticsService->topProducts(5);
        $securityAlerts = $this->analyticsService->securityAlerts();

        // Afiliados
        $pendingCommissions = AffiliateCommission::with('referral.referrer', 'referral.referred', 'orderItem.product')
            ->where('status', 'pending')
            ->latest()
            ->take(10)
            ->get();

        return view('admin.dashboard', compact(
            'stats', 'recentOrders', 'pendingTickets', 'activityLogs',
            'kpis', 'revenueData', 'usersData', 'topProducts', 'pendingCommissions',
            'securityAlerts'
        ));
    }

    public function reply(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'admin_response' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $this->ticketService->resolveTicket($id, $validated['admin_response']);

        return back()->with('success', 'RESPONSE_ENCRYPTED_AND_TRANSMITTED');
    }

    /**
     * Marcar una comisión de afiliado como pagada.
     */
    public function payCommission(Request $request, int $id): RedirectResponse
    {
        $commission = AffiliateCommission::findOrFail($id);
        $commission->update(['status' => 'paid', 'paid_at' => now()]);

        ActivityLogService::logRequest($request, Auth::id(), 'admin_commission_paid',
            "Comisión #{$commission->id} de {$commission->amount}€ pagada por admin #" . Auth::id());

        return back()->with('success', "COMMISSION_PAID: {$commission->commission_amount}€ → {$commission->referral?->referrer?->name}");
    }
}
