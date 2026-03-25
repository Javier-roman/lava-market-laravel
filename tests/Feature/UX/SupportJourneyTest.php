<?php

namespace Tests\Feature\UX;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BLOCK 4 — SUPPORT JOURNEY
 *
 * Verifies the complete support ticket lifecycle:
 * creation, validation, ID format, scoping, and admin reply flow.
 */
class SupportJourneyTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $role = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);
        $user->roles()->attach($role->id, ['granted_by_id' => null, 'granted_at' => now()]);
        return $user;
    }

    // ──────────────────────────────────────────────
    // TICKET CREATION
    // ──────────────────────────────────────────────

    /** @test */
    public function crear_ticket_devuelve_id_con_formato_lava(): void
    {
        // TicketService::generateTicketId() returns 'LAVA-XXXXXX'
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Test Subject Node',
            'message'  => 'This is a test message for support.',
            'priority' => 'medium',
        ]);

        $response->assertStatus(200);
        $ticketId = $response->json('ticket_id');
        $this->assertStringStartsWith('LAVA-', $ticketId);
    }

    /** @test */
    public function crear_ticket_lo_guarda_con_status_open(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Status Check',
            'message'  => 'Verifying the initial status of tickets.',
            'priority' => 'low',
        ]);

        $response->assertStatus(200);
        $ticketId = $response->json('ticket_id');

        $this->assertDatabaseHas('tickets', [
            'ticket_ref' => $ticketId,
            'status'     => 'open',
        ]);
    }

    /** @test */
    public function crear_ticket_lo_guarda_con_el_user_id_correcto(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'User ID Check',
            'message'  => 'Verifying the user_id is correctly assigned.',
            'priority' => 'high',
        ]);

        $response->assertStatus(200);
        $ticketId = $response->json('ticket_id');

        $this->assertDatabaseHas('tickets', [
            'ticket_ref' => $ticketId,
            'user_id'    => $user->id,
        ]);
    }

    /** @test */
    public function crear_ticket_con_prioridad_critical_funciona(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Critical Issue',
            'message'  => 'This is a critical priority ticket message.',
            'priority' => 'critical',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['message', 'ticket_id']);
    }

    // ──────────────────────────────────────────────
    // VALIDATION ERRORS
    // ──────────────────────────────────────────────

    /** @test */
    public function crear_ticket_con_prioridad_invalida_da_error(): void
    {
        // SupportController validates: 'in:low,medium,high,critical'
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Bad Priority',
            'message'  => 'This ticket has an invalid priority value.',
            'priority' => 'urgent', // Not a valid priority
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('priority');
    }

    /** @test */
    public function subject_demasiado_largo_da_error(): void
    {
        // max:255 on subject
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => str_repeat('A', 256), // One char over limit
            'message'  => 'Valid message for this test case.',
            'priority' => 'medium',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('subject');
    }

    /** @test */
    public function mensaje_demasiado_corto_da_error(): void
    {
        // min:5 on message
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Short Message Test',
            'message'  => 'Hi', // Only 2 chars, below min:5
            'priority' => 'low',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('message');
    }

    /** @test */
    public function mensaje_demasiado_largo_da_error(): void
    {
        // max:5000 on message
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Long Message Test',
            'message'  => str_repeat('X', 5001), // One char over limit
            'priority' => 'medium',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('message');
    }

    // ──────────────────────────────────────────────
    // API INTEGRATION
    // ──────────────────────────────────────────────

    /** @test */
    public function ticket_aparece_en_api_despues_de_crearlo(): void
    {
        $user = $this->verifiedUser();

        // Create a ticket
        $createResponse = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'API Visibility Test',
            'message'  => 'Testing that new tickets appear in the API.',
            'priority' => 'medium',
        ]);
        $createResponse->assertStatus(200);
        $ticketId = $createResponse->json('ticket_id');

        // Check it appears in the API
        $apiResponse = $this->actingAs($user)->getJson(route('api.my-tickets'));
        $apiResponse->assertStatus(200);

        $tickets = $apiResponse->json('tickets');
        $ticketIds = array_column($tickets, 'ticket_ref');
        $this->assertContains($ticketId, $ticketIds);
    }

    /** @test */
    public function dos_tickets_del_mismo_usuario_tienen_ids_diferentes(): void
    {
        $user = $this->verifiedUser();

        $response1 = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'First Ticket',
            'message'  => 'First ticket message content here.',
            'priority' => 'low',
        ]);
        $response2 = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Second Ticket',
            'message'  => 'Second ticket message content here.',
            'priority' => 'low',
        ]);

        $response1->assertStatus(200);
        $response2->assertStatus(200);

        $id1 = $response1->json('ticket_id');
        $id2 = $response2->json('ticket_id');

        $this->assertNotEquals($id1, $id2);
    }

    // ──────────────────────────────────────────────
    // ADMIN REPLY FLOW
    // ──────────────────────────────────────────────

    /** @test */
    public function ticket_sin_respuesta_admin_tiene_admin_response_null(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Unanswered Ticket',
            'message'  => 'Checking initial admin_response is null.',
            'priority' => 'medium',
        ]);

        $ticket = Ticket::where('user_id', $user->id)->first();
        $this->assertNotNull($ticket);
        // No staff reply should exist yet
        $this->assertDatabaseMissing('ticket_messages', ['ticket_id' => $ticket->id, 'is_staff_reply' => true]);
    }

    /** @test */
    public function ticket_respondido_por_admin_muestra_respuesta(): void
    {
        // Admin replies via POST /lava-admin/tickets/{id}/reply → admin.tickets.reply
        $user   = $this->verifiedUser();
        $admin  = $this->admin();
        $ticket = Ticket::factory()->create([
            'user_id' => $user->id,
            'status'  => 'open',
        ]);

        $this->actingAs($admin)->post(route('admin.tickets.reply', $ticket->id), [
            'admin_response' => 'Your issue has been resolved by the LAVA team.',
        ]);

        // User retrieves via API — check the response is visible
        $apiResponse = $this->actingAs($user)->getJson(route('api.my-tickets'));
        $apiResponse->assertStatus(200);

        $tickets = $apiResponse->json('tickets');
        $found   = collect($tickets)->firstWhere('id', $ticket->id);
        $this->assertNotNull($found);
        // Staff reply message should exist in ticket_messages
        $this->assertDatabaseHas('ticket_messages', ['ticket_id' => $ticket->id, 'is_staff_reply' => true]);
    }
}
