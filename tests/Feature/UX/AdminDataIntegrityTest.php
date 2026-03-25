<?php

namespace Tests\Feature\UX;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BLOQUE 11 — INTEGRIDAD DE DATOS DEL ADMIN
 *
 * Verifica que el panel admin muestra datos correctos y reales,
 * no solo que carga sin errores. Valida:
 * - Dashboard con datos reales devuelve cifras correctas
 * - Panel de seguridad con eventos reales los muestra
 * - Slugs de producto únicos
 * - Búsqueda de usuarios por email
 * - Paginación del perfil con muchas órdenes
 * - Búsqueda de usuarios no rompe con inputs extremos
 */
class AdminDataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $role = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);
        $user->roles()->attach($role->id, ['granted_by_id' => null, 'granted_at' => now()]);
        return $user;
    }

    private function verifiedUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attrs));
    }

    // ══════════════════════════════════════════════════════════════
    // DASHBOARD — Datos reales
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function dashboard_muestra_conteo_correcto_de_usuarios(): void
    {
        $admin = $this->admin();
        User::factory()->count(4)->create(['email_verified_at' => now()]);
        // Total: 5 (admin + 4)

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertViewHas('stats');

        $stats = $response->viewData('stats');
        $this->assertEquals(5, $stats['total_users']);
    }

    /** @test */
    public function dashboard_muestra_conteo_correcto_de_ordenes_completadas(): void
    {
        $admin   = $this->admin();
        $user    = $this->verifiedUser(['email' => 'buyer@lava.core']);

        Order::factory()->count(3)->create([
            'user_id' => $user->id,
            'status'  => 'completed',
        ]);

        Order::factory()->count(2)->create([
            'user_id' => $user->id,
            'status'  => 'pending',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $stats = $response->viewData('stats');
        $this->assertEquals(3, $stats['active_orders'],
            'Solo deben contarse las órdenes completed, no las pending');
        $this->assertEquals(2, $stats['pending_orders']);
    }

    /** @test */
    public function dashboard_muestra_revenue_total_correcto(): void
    {
        $admin   = $this->admin();
        $user    = $this->verifiedUser(['email' => 'buyer2@lava.core']);

        Order::factory()->create([
            'user_id' => $user->id,
            'status'  => 'completed', 'total' => 49.99,
        ]);
        Order::factory()->create([
            'user_id' => $user->id,
            'status'  => 'completed', 'total' => 99.99,
        ]);
        // Esta NO cuenta — es pending
        Order::factory()->create([
            'user_id' => $user->id,
            'status'  => 'pending', 'total' => 200.00,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $stats = $response->viewData('stats');
        $this->assertEquals(149.98, round($stats['total_revenue'], 2),
            'Solo debe sumar las órdenes completed');
    }

    /** @test */
    public function dashboard_muestra_conteo_correcto_de_tickets_abiertos(): void
    {
        $admin = $this->admin();
        $user  = $this->verifiedUser(['email' => 'ticketer@lava.core']);

        \App\Models\Ticket::factory()->count(3)->create(['user_id' => $user->id, 'status' => 'open']);
        \App\Models\Ticket::factory()->count(2)->create(['user_id' => $user->id, 'status' => 'resolved']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $stats = $response->viewData('stats');
        $this->assertEquals(3, $stats['open_tickets'],
            'Solo deben contarse los tickets con status open');
    }

    // ══════════════════════════════════════════════════════════════
    // PANEL DE SEGURIDAD — Datos reales
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function panel_seguridad_cuenta_logins_fallidos_correctamente(): void
    {
        $admin = $this->admin();

        // 3 login_failed en las últimas 24h
        ActivityLog::factory()->count(3)->create([
            'event'      => 'login_failed',
            'ip_address' => '192.168.1.100',
            'created_at' => now()->subHour(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.security'));

        $response->assertStatus(200);
        $response->assertViewHas('summary');
        $summary = $response->viewData('summary');
        $this->assertEquals(3, $summary['login_failed']);
    }

    /** @test */
    public function panel_seguridad_cuenta_bots_de_hoy(): void
    {
        $admin = $this->admin();

        ActivityLog::factory()->count(2)->create([
            'event'      => 'bot_detected',
            'created_at' => now()->subMinutes(30),
        ]);
        // Este es de ayer — no debe contar
        ActivityLog::factory()->create([
            'event'      => 'bot_detected',
            'created_at' => now()->subDay()->subHour(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.security'));

        $summary = $response->viewData('summary');
        $this->assertEquals(2, $summary['bots'],
            'Solo deben contarse los bots del día de hoy');
    }

    /** @test */
    public function panel_seguridad_marca_alerta_critica_con_injection_reciente(): void
    {
        $admin = $this->admin();

        ActivityLog::factory()->create([
            'event'      => 'injection_attempt',
            'created_at' => now()->subMinutes(30), // hace 30 min — dentro de las 2h
        ]);

        $response = $this->actingAs($admin)->get(route('admin.security'));

        $this->assertTrue($response->viewData('hasCritical'),
            'hasCritical debe ser true con injection_attempt reciente');
        $response->assertSee('CRITICAL_THREATS_DETECTED');
    }

    /** @test */
    public function panel_seguridad_no_alerta_con_eventos_antiguos(): void
    {
        $admin = $this->admin();

        // Injection de hace 3 horas — fuera del umbral de 2h
        ActivityLog::factory()->create([
            'event'      => 'injection_attempt',
            'created_at' => now()->subHours(3),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.security'));

        $this->assertFalse($response->viewData('hasCritical'),
            'hasCritical debe ser false con eventos de más de 2h');
        $response->assertDontSee('CRITICAL_THREATS_DETECTED');
    }

    /** @test */
    public function panel_seguridad_ip_atacante_aparece_en_lista(): void
    {
        $admin = $this->admin();

        ActivityLog::factory()->count(5)->create([
            'event'      => 'login_failed',
            'ip_address' => '10.0.0.99',
            'created_at' => now()->subHours(2),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.security'));

        $response->assertStatus(200);
        $response->assertSee('10.0.0.99');
    }

    // ══════════════════════════════════════════════════════════════
    // PRODUCTOS — Validaciones de negocio
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function crear_producto_con_slug_duplicado_da_error(): void
    {
        $admin = $this->admin();
        Product::factory()->create(['slug' => 'modulo-duplicado']);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name'            => 'Otro Módulo',
            'slug'            => 'modulo-duplicado', // ya existe
            'canvas_title'    => 'Otro Módulo',
            'canvas_subtitle' => 'Categoría Test',
            'body'            => 'Descripción válida aquí.',
            'price'           => 29.99,
            'docker_image'    => 'lava/otro:latest',
        ]);

        $response->assertSessionHasErrors('slug');
        $this->assertDatabaseCount('products', 1); // solo el original
    }

    /** @test */
    public function crear_producto_con_precio_negativo_da_error(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name'            => 'Producto Negativo',
            'slug'            => 'producto-negativo',
            'canvas_title'    => 'Producto Negativo',
            'canvas_subtitle' => 'Categoría Test',
            'body'            => 'Descripción válida del módulo.',
            'price'           => -10, // precio inválido
            'docker_image'    => 'lava/neg:latest',
        ]);

        $response->assertSessionHasErrors('price');
    }

    /** @test */
    public function editar_producto_con_slug_de_otro_producto_da_error(): void
    {
        $admin    = $this->admin();
        $product1 = Product::factory()->create(['slug' => 'slug-uno']);
        $product2 = Product::factory()->create(['slug' => 'slug-dos']);

        $response = $this->actingAs($admin)->put(
            route('admin.products.update', $product2),
            [
                'name'            => 'Producto Dos Editado',
                'slug'            => 'slug-uno', // slug ya usado por product1
                'canvas_title'    => 'Producto Dos Editado',
                'canvas_subtitle' => 'Categoría Test',
                'body'            => 'Descripción válida.',
                'price'           => 49.99,
                'docker_image'    => 'lava/dos:latest',
            ]
        );

        $response->assertSessionHasErrors('slug');
    }

    // ══════════════════════════════════════════════════════════════
    // BÚSQUEDA DE USUARIOS
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function busqueda_por_email_devuelve_usuario_correcto(): void
    {
        $admin = $this->admin();
        User::factory()->create(['email' => 'buscar@lava.core', 'email_verified_at' => now()]);
        User::factory()->create(['email' => 'otro@lava.core', 'email_verified_at' => now()]);

        $response = $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'buscar@lava.core']));

        $response->assertStatus(200);
        $response->assertSee('buscar@lava.core');
        $response->assertDontSee('otro@lava.core');
    }

    /** @test */
    public function busqueda_sin_resultados_no_rompe_la_vista(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'usuario-que-no-existe-xyz']));

        $response->assertStatus(200);
        // No debe dar error, debe mostrar lista vacía
    }

    /** @test */
    public function busqueda_con_string_muy_largo_no_rompe_la_vista(): void
    {
        // Protección contra ReDoS — UserController limita a 100 chars
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => str_repeat('a', 200)]));

        $response->assertStatus(200);
    }

    // ══════════════════════════════════════════════════════════════
    // PAGINACIÓN DEL PERFIL
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function perfil_con_mas_de_15_ordenes_pagina_correctamente(): void
    {
        $user = $this->verifiedUser();

        // Crear 20 órdenes (más que el page size de 15)
        Order::factory()->count(20)->create([
            'user_id' => $user->id,
            'status'  => 'completed',
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertViewHas('payments');

        $payments = $response->viewData('payments');
        // Debe paginar — primera página tiene 15 items
        $this->assertEquals(15, $payments->count());
        $this->assertEquals(20, $payments->total());
        $this->assertTrue($payments->hasPages());
    }

    /** @test */
    public function perfil_segunda_pagina_de_ordenes_carga_correctamente(): void
    {
        $user = $this->verifiedUser();

        Order::factory()->count(20)->create([
            'user_id' => $user->id,
            'status'  => 'completed',
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit') . '?page=2');

        $response->assertStatus(200);
        $payments = $response->viewData('payments');
        $this->assertEquals(5, $payments->count()); // 20 - 15 = 5 en página 2
    }
}
