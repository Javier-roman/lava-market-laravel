<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_PROFILE_TESTS
 *
 * Comprueba los 6 módulos de la TERMINAL_CORE:
 * editar identidad, cambiar contraseña, vault, billing, soporte, terminate.
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    // ──────────────────────────────────────────────────────────────
    // MÓDULO 01: IDENTITY_OVERWRITE
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function usuario_puede_actualizar_su_nombre(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)
             ->putJson(route('profile.update'), [
                 'name'  => 'Nuevo Nombre',
                 'email' => $user->email,
             ])
             ->assertJson(['message' => 'IDENTITY_SYNC_COMPLETE']);

        $this->assertDatabaseHas('users', ['name' => 'Nuevo Nombre']);
    }

    /** @test */
    public function usuario_no_puede_usar_email_de_otro_usuario(): void
    {
        $user1 = $this->verifiedUser();
        $user2 = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user1)
             ->putJson(route('profile.update'), [
                 'name'  => $user1->name,
                 'email' => $user2->email,
             ])
             ->assertJsonValidationErrors('email');
    }

    // ──────────────────────────────────────────────────────────────
    // MÓDULO 02: ACCESS_SECURITY
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function usuario_puede_cambiar_su_password(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('passwordvieja123'),
        ]);

        $this->actingAs($user)
             ->putJson(route('profile.password.update'), [
                 'current_password'      => 'passwordvieja123',
                 'password'              => 'NuevaPass123',
                 'password_confirmation' => 'NuevaPass123',
             ])
             ->assertJson(['message' => 'SECURITY_PROTOCOLS_UPDATED']);
    }

    /** @test */
    public function cambio_de_password_falla_si_actual_es_incorrecta(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('passwordcorrecta'),
        ]);

        $this->actingAs($user)
             ->putJson(route('profile.password.update'), [
                 'current_password'      => 'incorrecta',
                 'password'              => 'NuevaPass123',
                 'password_confirmation' => 'NuevaPass123',
             ])
             ->assertJsonValidationErrors('current_password');
    }

    // ──────────────────────────────────────────────────────────────
    // MÓDULO 03: ASSET_VAULT
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function usuario_no_puede_descargar_producto_que_no_posee(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->get(route('profile.download', $product->id))
             ->assertForbidden();
    }

    /** @test */
    public function usuario_puede_acceder_a_descarga_de_producto_comprado(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create();

        $order     = Order::factory()->create(['user_id' => $user->id, 'status' => 'completed']);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);
        License::factory()->create([
            'order_item_id' => $orderItem->id,
            'user_id'       => $user->id,
            'product_id'    => $product->id,
            'status'        => 'active',
            'activated_at'  => now(),
        ]);

        $this->actingAs($user)
             ->get(route('profile.download', $product->id))
             ->assertRedirect();
    }

    // ──────────────────────────────────────────────────────────────
    // MÓDULO 05: CORE_SUPPORT
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function usuario_puede_crear_ticket_de_soporte(): void
    {
        $user = $this->verifiedUser();

        // FIX: assertJsonFragment(['ticket_id' => true]) era incorrecto.
        // La respuesta devuelve ticket_id como string ('LAVA-xxxxxx'), no boolean.
        // Usamos assertJsonStructure para verificar que el campo existe,
        // y assertJsonPath con closure para verificar el formato LAVA-.
        $this->actingAs($user)
             ->postJson(route('support.store'), [
                 'subject'  => 'Problema con el sistema',
                 'message'  => 'No puedo acceder a mi modulo comprado.',
                 'priority' => 'high',
             ])
             ->assertOk()
             ->assertJsonStructure(['message', 'ticket_id'])
             ->assertJsonPath('ticket_id', fn ($v) => str_starts_with($v, 'LAVA-'));

        $this->assertDatabaseHas('tickets', [
            'user_id' => $user->id,
            'status'  => 'open',
        ]);
    }

    /** @test */
    public function ticket_falla_si_mensaje_es_muy_corto(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)
             ->postJson(route('support.store'), [
                 'subject'  => 'Problema',
                 'message'  => 'Ok',
                 'priority' => 'low',
             ])
             ->assertJsonValidationErrors('message');
    }

    /** @test */
    public function invitado_no_puede_crear_tickets(): void
    {
        $this->postJson(route('support.store'), [
            'subject'  => 'Test',
            'message'  => 'Mensaje de prueba largo',
            'priority' => 'low',
        ])->assertUnauthorized();
    }

    // ──────────────────────────────────────────────────────────────
    // MÓDULO 06: TERMINATE_NODE
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function usuario_puede_eliminar_su_cuenta_con_confirmacion_correcta(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('mipassword123'),
        ]);

        $this->actingAs($user)
             ->delete(route('profile.terminate'), [
                 'confirm_email'    => $user->email,
                 'current_password' => 'mipassword123',
             ])
             ->assertRedirect('/');

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertGuest();
    }

    /** @test */
    public function terminate_falla_si_email_no_coincide(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('mipassword123'),
        ]);

        $this->actingAs($user)
             ->delete(route('profile.terminate'), [
                 'confirm_email'    => 'emailincorrecto@test.com',
                 'current_password' => 'mipassword123',
             ])
             ->assertSessionHasErrors('confirm_email');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_at' => null]);
    }
}
