<?php

namespace Tests\Feature\UX;

use App\Models\Order;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BLOQUE 8 — PANEL DE ADMINISTRACIÓN UX
 *
 * Verifica que la experiencia del administrador en el GOD_MODE
 * funciona correctamente: navegación, acciones, feedback y
 * el nuevo panel de seguridad.
 */
class AdminPanelJourneyTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $role = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);
        $user->roles()->attach($role->id, ['granted_by_id' => null, 'granted_at' => now()]);
        return $user;
    }

    private function regularUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    // ══════════════════════════════════════════════════════════════
    // ACCESO AL PANEL
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function admin_puede_acceder_al_dashboard(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.dashboard'));
        $response->assertStatus(200);
    }

    /** @test */
    public function admin_puede_acceder_a_products(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.products.index'));
        $response->assertStatus(200);
    }

    /** @test */
    public function admin_puede_acceder_a_users(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.users.index'));
        $response->assertStatus(200);
    }

    /** @test */
    public function admin_puede_acceder_al_panel_de_seguridad(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.security'));
        $response->assertStatus(200);
    }

    /** @test */
    public function usuario_normal_no_puede_acceder_al_panel_de_seguridad(): void
    {
        $response = $this->actingAs($this->regularUser())->get(route('admin.security'));
        $response->assertStatus(403);
    }

    /** @test */
    public function invitado_no_puede_acceder_al_panel_de_seguridad(): void
    {
        $response = $this->get(route('admin.security'));
        $response->assertRedirect(route('login'));
    }

    // ══════════════════════════════════════════════════════════════
    // GESTIÓN DE PRODUCTOS
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function admin_puede_crear_un_producto(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name'            => 'Nuevo Módulo Test',
            'slug'            => 'nuevo-modulo-test',
            'canvas_title'    => 'Nuevo Módulo Test',
            'canvas_subtitle' => 'Testing',
            'body'            => 'Descripción del módulo.',
            'price'           => 49.99,
            'docker_image'    => 'lava/test:latest',
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', ['name' => 'Nuevo Módulo Test']);
    }

    /** @test */
    public function admin_puede_editar_un_producto(): void
    {
        $admin   = $this->admin();
        $product = Product::factory()->create(['name' => 'Producto Original']);

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name'            => 'Producto Editado',
            'slug'            => 'producto-editado',
            'canvas_title'    => 'Producto Editado',
            'canvas_subtitle' => 'Categoría editada',
            'body'            => 'Descripción editada del módulo.',
            'price'           => 59.99,
            'docker_image'    => 'lava/edited:latest',
        ]);

        $this->assertDatabaseHas('products', ['name' => 'Producto Editado']);
        $this->assertDatabaseMissing('products', ['name' => 'Producto Original']);
    }

    /** @test */
    public function admin_puede_eliminar_un_producto(): void
    {
        $admin   = $this->admin();
        $product = Product::factory()->create(['name' => 'Producto A Borrar']);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product));

        $this->assertDatabaseMissing('products', ['name' => 'Producto A Borrar']);
    }

    /** @test */
    public function crear_producto_sin_nombre_da_error_de_validacion(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name'  => '', // requerido
            'price' => 49.99,
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('products', 0);
    }

    // ══════════════════════════════════════════════════════════════
    // GESTIÓN DE USUARIOS
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function admin_puede_ver_lista_de_usuarios(): void
    {
        $admin = $this->admin();
        User::factory()->count(3)->create(['email_verified_at' => now()]);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertStatus(200);
    }

    /** @test */
    public function admin_puede_otorgar_rol_admin_a_usuario(): void
    {
        $admin   = $this->admin();
        $user    = $this->regularUser();

        $this->assertFalse($user->fresh()->hasRole('admin'));

        $this->actingAs($admin)->post(route('admin.users.toggle-admin', $user));

        $this->assertTrue($user->fresh()->hasRole('admin'));
    }

    /** @test */
    public function admin_puede_revocar_rol_admin(): void
    {
        $admin     = $this->admin();
        $otroAdmin = User::factory()->create(['email_verified_at' => now()]);
        $role      = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);
        $otroAdmin->roles()->attach($role->id, ['granted_by_id' => null, 'granted_at' => now()]);

        $this->actingAs($admin)->post(route('admin.users.toggle-admin', $otroAdmin));

        $this->assertFalse($otroAdmin->fresh()->hasRole('admin'));
    }

    /** @test */
    public function admin_no_puede_quitarse_el_rol_a_si_mismo(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->post(route('admin.users.toggle-admin', $admin));

        // Debe devolver error, no procesar la acción
        $response->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->hasRole('admin'), 'El admin no debe poder quitarse su propio rol');
    }

    /** @test */
    public function admin_puede_eliminar_usuario(): void
    {
        $admin   = $this->admin();
        $user    = $this->regularUser();
        $userId  = $user->id;

        $this->actingAs($admin)->delete(route('admin.users.destroy', $user));

        $this->assertSoftDeleted('users', ['id' => $userId]);
    }

    /** @test */
    public function admin_no_puede_eliminarse_a_si_mismo(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'deleted_at' => null]);
    }

    /** @test */
    public function busqueda_de_usuarios_devuelve_resultados_correctos(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Javier Lava', 'email_verified_at' => now()]);
        User::factory()->create(['name' => 'Maria Test', 'email_verified_at' => now()]);

        $response = $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Javier']));

        $response->assertStatus(200);
        $response->assertSee('Javier Lava');
    }

    // ══════════════════════════════════════════════════════════════
    // TICKETS DESDE ADMIN
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function admin_puede_responder_ticket_y_aparece_en_dashboard(): void
    {
        $admin  = $this->admin();
        $user   = $this->regularUser();
        $ticket = Ticket::factory()->create([
            'user_id' => $user->id,
            'status'  => 'open',
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.tickets.reply', $ticket->id),
            ['admin_response' => 'Incidencia revisada y resuelta correctamente.']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $ticket->refresh();
        $this->assertEquals('resolved', $ticket->status);
        $this->assertDatabaseHas('ticket_messages', ['ticket_id' => $ticket->id, 'is_staff_reply' => true]);
    }

    /** @test */
    public function respuesta_de_admin_demasiado_corta_da_error(): void
    {
        $admin  = $this->admin();
        $ticket = Ticket::factory()->create(['status' => 'open']);

        $response = $this->actingAs($admin)->post(
            route('admin.tickets.reply', $ticket->id),
            ['admin_response' => 'ok'] // menos de 3 caracteres
        );

        $response->assertSessionHasErrors('admin_response');
        $ticket->refresh();
        $this->assertEquals('open', $ticket->status);
    }

    // ══════════════════════════════════════════════════════════════
    // PANEL DE SEGURIDAD — Contenido
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function panel_seguridad_carga_correctamente_sin_eventos(): void
    {
        // Sin ningún activity_log — el panel no debe romperse
        $response = $this->actingAs($this->admin())->get(route('admin.security'));

        $response->assertStatus(200);
        $response->assertSee('LAVA_SECURITY_CORE');
        $response->assertSee('LAST_24H_SUMMARY');
    }

    /** @test */
    public function panel_seguridad_muestra_seccion_de_log_completo(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.security'));

        $response->assertStatus(200);
        $response->assertSee('FULL_ACTIVITY_LOG');
    }

    /** @test */
    public function panel_seguridad_muestra_seccion_de_ips_atacantes(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.security'));

        $response->assertStatus(200);
        $response->assertSee('TOP_ATTACKER_IPs');
    }

    /** @test */
    public function panel_seguridad_muestra_seccion_de_audit_trail(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.security'));

        $response->assertStatus(200);
        $response->assertSee('ADMIN_AUDIT_TRAIL');
    }

    /** @test */
    public function panel_seguridad_no_tiene_banner_critico_sin_eventos(): void
    {
        // Sin injection_attempt ni ip_blocked recientes, no debe haber banner rojo
        $response = $this->actingAs($this->admin())->get(route('admin.security'));

        $response->assertStatus(200);
        $response->assertDontSee('CRITICAL_THREATS_DETECTED');
    }
}
