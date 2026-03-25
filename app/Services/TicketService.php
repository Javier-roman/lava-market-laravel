<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * LAVA_TICKET_SERVICE — Gestión centralizada del sistema de soporte.
 */
class TicketService
{
    /**
     * Crea un nuevo ticket con su primer mensaje en ticket_messages.
     */
    public function createTicket(User $user, array $data): Ticket
    {
        $ticket = Ticket::create([
            'user_id'   => $user->id,
            'subject'   => $data['subject'],
            'priority'  => $data['priority'],
            'status'    => 'open',
            'ticket_ref' => $this->generateTicketRef(),
        ]);

        TicketMessage::create([
            'ticket_id'     => $ticket->id,
            'author_id'     => $user->id,
            'is_staff_reply' => false,
            'body'          => $data['message'],
        ]);

        Log::info("NEXUS_TICKET: #{$ticket->ticket_ref} creado por user #{$user->id}");

        return $ticket;
    }

    /**
     * Responde un ticket creando un TicketMessage de staff y marcándolo como resuelto.
     */
    public function resolveTicket(int $ticketId, string $response): Ticket
    {
        $ticket = Ticket::findOrFail($ticketId);

        TicketMessage::create([
            'ticket_id'      => $ticket->id,
            'author_id'      => auth()->id() ?? $ticket->user_id,
            'is_staff_reply' => true,
            'body'           => $response,
        ]);

        $ticket->update([
            'status'      => 'resolved',
            'resolved_at' => now(),
        ]);

        Log::info("NEXUS_TICKET: #{$ticket->ticket_ref} marcado como resuelto");

        return $ticket;
    }

    private function generateTicketRef(): string
    {
        do {
            $ref = 'LAVA-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        } while (Ticket::where('ticket_ref', $ref)->exists());

        return $ref;
    }
}
