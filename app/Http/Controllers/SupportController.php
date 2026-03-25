<?php

namespace App\Http\Controllers;

use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * LAVA_SUPPORT_CONTROLLER
 *
 * Gestiona la creación de tickets de soporte desde la TERMINAL_CORE.
 * Requiere autenticación (middleware 'auth' en routes/web.php).
 */
class SupportController extends Controller
{
    private TicketService $ticketService;

    public function __construct(TicketService $ticketService)
    {
        $this->ticketService = $ticketService;
    }

    /**
     * Registra un nuevo ticket de soporte en el núcleo LAVA.
     */
    public function store(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'subject'  => ['required', 'string', 'max:255'],
            'message'  => ['required', 'string', 'min:5', 'max:5000'],
            'priority' => ['required', 'in:low,medium,high,critical'],
        ]);

        $ticket = $this->ticketService->createTicket(Auth::user(), $validated);

        if ($request->expectsJson()) {
            return response()->json([
                'message'   => "TICKET_INDEXED: #{$ticket->ticket_ref}",
                'ticket_id' => $ticket->ticket_ref,
            ]);
        }

        return back()->with('success', "SYSTEM_REPORT_INDEXED: #{$ticket->ticket_ref} registrado en el núcleo.");
    }
}
