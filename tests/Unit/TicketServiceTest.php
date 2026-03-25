<?php

namespace Tests\Unit;

use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_TICKET_SERVICE_TESTS
 *
 * Tests unitarios del TicketService.
 * Comprueba la lógica de negocio aislada.
 */
class TicketServiceTest extends TestCase
{
    use RefreshDatabase;

    private TicketService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TicketService();
    }

    /** @test */
    public function crea_ticket_con_id_unico_formato_lava(): void
    {
        $user   = User::factory()->create();
        $ticket = $this->service->createTicket($user, [
            'subject'  => 'Test subject',
            'message'  => 'Test message largo',
            'priority' => 'low',
        ]);

        $this->assertStringStartsWith('LAVA-', $ticket->ticket_ref);
        $this->assertEquals(11, strlen($ticket->ticket_ref)); // LAVA- (5) + 6 chars
        $this->assertEquals('open', $ticket->status);
        $this->assertEquals($user->id, $ticket->user_id);
    }

    /** @test */
    public function dos_tickets_tienen_ids_distintos(): void
    {
        $user = User::factory()->create();

        $t1 = $this->service->createTicket($user, [
            'subject'  => 'Ticket 1',
            'message'  => 'Mensaje del ticket 1',
            'priority' => 'low',
        ]);

        $t2 = $this->service->createTicket($user, [
            'subject'  => 'Ticket 2',
            'message'  => 'Mensaje del ticket 2',
            'priority' => 'high',
        ]);

        $this->assertNotEquals($t1->ticket_ref, $t2->ticket_ref);
    }

    /** @test */
    public function resolver_ticket_cambia_status_a_resolved(): void
    {
        $ticket = Ticket::factory()->create(['status' => 'open']);

        $resolved = $this->service->resolveTicket($ticket->id, 'Problema solucionado.');

        $this->assertEquals('resolved', $resolved->status);
        // Admin reply is stored as a TicketMessage with is_staff_reply = true
        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id'     => $ticket->id,
            'is_staff_reply' => true,
        ]);
    }

    /** @test */
    public function resolver_ticket_inexistente_lanza_excepcion(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->service->resolveTicket(99999, 'Respuesta');
    }
}
