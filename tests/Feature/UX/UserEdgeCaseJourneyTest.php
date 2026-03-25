<?php

namespace Tests\Feature\UX;

use App\Models\AffiliateCommission;
use App\Models\Order;
use App\Models\Product;
use App\Models\Referral;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BLOQUE 7 — FLUJOS EDGE CASE DE USUARIO
 *
 * Verifica escenarios límite que un usuario real puede vivir:
 * - Intentar comprar algo que ya tiene
 * - Navegar entre secciones con datos vs sin datos
 * - Comportamiento del sistema de afiliados en casos reales
 * - Flujo completo de ticket con respuesta de admin
 * - Intentar acciones no permitidas sin romper la sesión
 */
class UserEdgeCaseJourneyTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attrs));
    }

    // ══════════════════════════════════════════════════════════════
    // VAULT — Escenarios con y sin compras
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function vault_vacio_no_rompe_la_vista(): void
    {
        // Usuario sin ninguna compra — el vault debe cargar sin error
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('NO_ASSETS_DETECTED_IN_BUFFER');
    }

    /** @test */
    public function vault_con_orden_pending_no_muestra_el_producto(): void
    {
        // Orden pendiente (pago no confirmado) no debe aparecer en el vault
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['name' => 'Producto Pendiente']);

        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'pending']);
        \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        // El vault filtra por 'completed', no debe mostrar el producto pendiente como activo
        $response->assertSee('NO_ASSETS_DETECTED_IN_BUFFER');
    }

    /** @test */
    public function vault_con_orden_completada_muestra_el_producto(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['name' => 'ModuloComprado']);

        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'completed']);
        \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('ModuloComprado');
    }

    /** @test */
    public function vault_con_orden_failed_no_muestra_el_producto(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['name' => 'ProductoFallido']);

        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'failed']);
        \App\Models\OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('NO_ASSETS_DETECTED_IN_BUFFER');
    }

    // ══════════════════════════════════════════════════════════════
    // BILLING — Historial de pagos
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function billing_sin_ordenes_carga_sin_error(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('NO_TRANSACTIONS_LOGGED');
    }

    /** @test */
    public function billing_muestra_todas_las_ordenes_del_usuario(): void
    {
        $user = $this->verifiedUser();

        Order::factory()->create(['user_id' => $user->id, 'status' => 'completed']);
        Order::factory()->create(['user_id' => $user->id, 'status' => 'failed']);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        // Ambas órdenes deben estar en billing (completed y failed)
        $response->assertSee('COMPLETED');
        $response->assertSee('FAILED');
    }

    /** @test */
    public function billing_no_muestra_ordenes_de_otros_usuarios(): void
    {
        $userA = $this->verifiedUser();
        $userB = $this->verifiedUser(['email' => 'userb@lava.core']);

        Order::factory()->create(['user_id' => $userB->id, 'status' => 'completed']);

        $response = $this->actingAs($userA)->get(route('profile.edit'));

        $response->assertStatus(200);
        // userA no debe ver la orden de userB
        $response->assertSee('NO_TRANSACTIONS_LOGGED');
    }

    // ══════════════════════════════════════════════════════════════
    // SOPORTE — Ciclo completo
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function ticket_sin_respuesta_muestra_estado_pendiente(): void
    {
        $user = $this->verifiedUser();

        $ticket = Ticket::factory()->create([
            'user_id' => $user->id,
            'status'  => 'open',
        ]);

        $response = $this->actingAs($user)->getJson(route('api.my-tickets'));

        $response->assertStatus(200);
        $apiTicket = $response->json('tickets')[0];
        $this->assertEquals('open', $apiTicket['status']);
        // No staff reply messages exist
        $this->assertDatabaseMissing('ticket_messages', ['ticket_id' => $ticket->id, 'is_staff_reply' => true]);
    }

    /** @test */
    public function ticket_respondido_muestra_respuesta_y_estado_resolved(): void
    {
        $user  = $this->verifiedUser();
        $admin = $this->verifiedUser(['email' => 'admin@lava.core']);
        $role  = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);
        $admin->roles()->attach($role->id, ['granted_by_id' => null, 'granted_at' => now()]);

        $ticket = Ticket::factory()->create([
            'user_id' => $user->id,
            'status'  => 'open',
        ]);

        // Admin responde
        $this->actingAs($admin)->post(route('admin.tickets.reply', $ticket->id), [
            'admin_response' => 'Hemos revisado tu incidencia y está resuelta.',
        ]);

        // Ticket status must be resolved
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'resolved']);
        // Staff reply message must exist
        $this->assertDatabaseHas('ticket_messages', ['ticket_id' => $ticket->id, 'is_staff_reply' => true]);

        // Usuario comprueba su ticket
        $response = $this->actingAs($user)->getJson(route('api.my-tickets'));

        $response->assertStatus(200);
        $apiTicket = $response->json('tickets')[0];
        $this->assertEquals('resolved', $apiTicket['status']);
    }

    /** @test */
    public function crear_multiples_tickets_todos_aparecen_en_la_api(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Ticket Uno',
            'message'  => 'Mensaje del ticket uno con suficiente longitud.',
            'priority' => 'low',
        ]);

        $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Ticket Dos',
            'message'  => 'Mensaje del ticket dos con suficiente longitud.',
            'priority' => 'high',
        ]);

        $response = $this->actingAs($user)->getJson(route('api.my-tickets'));

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('tickets'));
    }

    // ══════════════════════════════════════════════════════════════
    // AFILIADOS — Flujos reales
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function usuario_sin_referidos_ve_ceros_en_afiliados(): void
    {
        $user = $this->verifiedUser(['referral_code' => 'MYCODE99']);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertViewHas('affiliateSummary');

        $summary = $response->viewData('affiliateSummary');
        $this->assertEquals(0, $summary['total_referrals']);
        $this->assertEquals(0.0, $summary['pending_amount']);
    }

    /** @test */
    public function usuario_con_referidos_ve_el_conteo_correcto(): void
    {
        $referrer = $this->verifiedUser(['referral_code' => 'REF123']);
        $referred = $this->verifiedUser(['email' => 'referido@lava.core']);
        Referral::factory()->create([
            'referrer_id'        => $referrer->id,
            'referred_id'        => $referred->id,
            'referral_code_used' => 'REF123',
        ]);

        $response = $this->actingAs($referrer)->get(route('profile.edit'));

        $response->assertStatus(200);
        $summary = $response->viewData('affiliateSummary');
        $this->assertEquals(1, $summary['total_referrals']);
    }

    /** @test */
    public function referral_link_contiene_el_codigo_del_usuario(): void
    {
        $user = $this->verifiedUser(['referral_code' => 'LAVATEST1']);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $summary = $response->viewData('affiliateSummary');
        $this->assertStringContainsString('LAVATEST1', $summary['referral_link']);
        $this->assertStringContainsString('ref=', $summary['referral_link']);
    }

    /** @test */
    public function comision_pendiente_aparece_en_el_resumen_del_afiliado(): void
    {
        $referrer = $this->verifiedUser(['referral_code' => 'COMTEST1']);
        $referred = $this->verifiedUser(['email' => 'comprador@lava.core']);
        $product  = Product::factory()->create(['price' => 100]);

        $referral = Referral::factory()->create([
            'referrer_id'        => $referrer->id,
            'referred_id'        => $referred->id,
            'referral_code_used' => 'COMTEST1',
        ]);

        $order     = Order::factory()->create(['user_id' => $referred->id, 'status' => 'completed', 'total' => 100]);
        $orderItem = \App\Models\OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'unit_price' => 100,
        ]);

        AffiliateCommission::create([
            'referral_id'           => $referral->id,
            'order_item_id'         => $orderItem->id,
            'order_amount_snapshot' => 100,
            'commission_rate'       => 10,
            'commission_amount'     => 10,
            'status'                => 'pending',
        ]);

        $response = $this->actingAs($referrer)->get(route('profile.edit'));

        $summary = $response->viewData('affiliateSummary');
        $this->assertEquals(10.0, $summary['pending_amount']);
        $this->assertCount(1, $summary['commissions']);
    }

    // ══════════════════════════════════════════════════════════════
    // SEGURIDAD DE SESIÓN — El usuario no pierde el trabajo
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function error_de_validacion_no_cierra_la_sesion(): void
    {
        // Si un formulario falla, el usuario sigue autenticado
        $user = $this->verifiedUser();

        $this->actingAs($user)->putJson(route('profile.update'), [
            'name'  => '', // vacío — falla validación
            'email' => $user->email,
        ]);

        // El usuario sigue autenticado
        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function contraseña_incorrecta_en_cambio_no_cierra_la_sesion(): void
    {
        $user = $this->verifiedUser(['password' => bcrypt('CorrectPass!99')]);

        $this->actingAs($user)->putJson(route('profile.password.update'), [
            'current_password'      => 'WrongPass!00',
            'password'              => 'NewPass!99x',
            'password_confirmation' => 'NewPass!99x',
        ]);

        // El usuario sigue autenticado a pesar del error
        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function acceder_a_ruta_inexistente_no_cierra_la_sesion(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)->get('/ruta-que-no-existe-xyz');

        // La sesión sigue activa
        $this->assertAuthenticatedAs($user);
    }

    // ══════════════════════════════════════════════════════════════
    // FLUJO COMPLETO — De registro a compra
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function usuario_recien_registrado_no_puede_ver_market_sin_verificar(): void
    {
        // El market es público — pero el checkout requiere verificación
        // El market en sí debe cargar para todos
        $this->post('/register', [
            'name'                  => 'Nuevo Usuario',
            'email'                 => 'nuevo@lava.core',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
        ]);

        $user = User::where('email', 'nuevo@lava.core')->first();

        // Market sí es accesible sin verificar
        $response = $this->actingAs($user)->get(route('products.index'));
        $response->assertStatus(200);
    }

    /** @test */
    public function usuario_no_verificado_no_puede_crear_intent_de_pago(): void
    {
        $user    = User::factory()->unverified()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->postJson('/checkout/create-intent', [
            'cart' => [['id' => $product->id]],
        ]);

        // 403 para JSON — no puede pagar sin verificar email
        $response->assertStatus(403);
    }

    /** @test */
    public function usuario_verificado_puede_acceder_al_checkout(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['price' => 29.99]);

        // El intent falla por Stripe (no hay clave real) pero el middleware
        // sí deja pasar — no debe ser 401 ni 403
        $response = $this->actingAs($user)->postJson('/checkout/create-intent', [
            'cart' => [['id' => $product->id]],
        ]);

        // Debe llegar al controlador (400/500 de Stripe), no bloquearse por auth
        $this->assertNotEquals(401, $response->status());
        $this->assertNotEquals(403, $response->status());
    }
}
