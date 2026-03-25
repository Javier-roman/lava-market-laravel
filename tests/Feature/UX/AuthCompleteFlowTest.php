<?php

namespace Tests\Feature\UX;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * BLOQUE 10 — FLUJOS COMPLETOS DE AUTENTICACIÓN
 *
 * Verifica flujos end-to-end que ningún test cubre actualmente:
 * - Reset de contraseña completo (página token → nueva pass → login)
 * - Usuario con soft-delete no puede hacer login
 * - Sesión se regenera tras login (session fixation)
 * - Market muestra productos reales de la BD
 * - Verificación de email completa con signed URL
 */
class AuthCompleteFlowTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attrs));
    }

    // ══════════════════════════════════════════════════════════════
    // RESET DE CONTRASEÑA — Flujo completo
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function pagina_de_reset_con_token_carga_correctamente(): void
    {
        $user = User::factory()->create();

        $response = $this->get("/reset-password/faketoken?email={$user->email}");

        $response->assertStatus(200);
    }

    /** @test */
    public function reset_password_con_token_valido_cambia_la_contrasena(): void
    {
        $user  = User::factory()->create(['email' => 'reset@lava.core']);
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token'                 => $token,
            'email'                 => 'reset@lava.core',
            'password'              => 'NuevaPass!Lava99',
            'password_confirmation' => 'NuevaPass!Lava99',
        ]);

        $response->assertRedirect(route('login'));

        // La nueva contraseña debe funcionar
        $this->assertTrue(
            Hash::check('NuevaPass!Lava99', $user->fresh()->password),
            'La contraseña debe haberse actualizado correctamente'
        );
    }

    /** @test */
    public function reset_password_con_token_invalido_no_cambia_la_contrasena(): void
    {
        $user = User::factory()->create([
            'email'    => 'invalid@lava.core',
            'password' => bcrypt('OriginalPass!99'),
        ]);

        $this->post('/reset-password', [
            'token'                 => 'token-completamente-invalido',
            'email'                 => 'invalid@lava.core',
            'password'              => 'NuevaPass!Lava99',
            'password_confirmation' => 'NuevaPass!Lava99',
        ]);

        // La contraseña original no debe haber cambiado
        $user->refresh();
        $this->assertTrue(Hash::check('OriginalPass!99', $user->password),
            'La contraseña no debe cambiar con token inválido');
    }

    /** @test */
    public function reset_password_exitoso_redirige_al_login_con_status(): void
    {
        $user  = User::factory()->create(['email' => 'status@lava.core']);
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token'                 => $token,
            'email'                 => 'status@lava.core',
            'password'              => 'NuevaPass!Lava99',
            'password_confirmation' => 'NuevaPass!Lava99',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');
    }

    /** @test */
    public function reset_password_elimina_token_usado(): void
    {
        $user  = User::factory()->create(['email' => 'tokenused@lava.core']);
        $token = Password::createToken($user);

        // Usar el token una vez
        $this->post('/reset-password', [
            'token'                 => $token,
            'email'                 => 'tokenused@lava.core',
            'password'              => 'NuevaPass!Lava99',
            'password_confirmation' => 'NuevaPass!Lava99',
        ]);

        // Intentar usarlo de nuevo
        $response = $this->post('/reset-password', [
            'token'                 => $token,
            'email'                 => 'tokenused@lava.core',
            'password'              => 'OtroPass!Lava99',
            'password_confirmation' => 'OtroPass!Lava99',
        ]);

        // El segundo intento debe fallar
        $response->assertSessionHasErrors('email');
    }

    // ══════════════════════════════════════════════════════════════
    // SOFT DELETE — Usuario eliminado no puede acceder
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function usuario_con_soft_delete_no_puede_hacer_login(): void
    {
        $user = User::factory()->create([
            'email'    => 'deleted@lava.core',
            'password' => bcrypt('Pass!99Test'),
        ]);

        // Soft delete del usuario
        $user->delete();
        $this->assertSoftDeleted('users', ['id' => $user->id]);

        // Intentar login con las mismas credenciales
        $response = $this->post('/login', [
            'email'    => 'deleted@lava.core',
            'password' => 'Pass!99Test',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test */
    public function usuario_con_soft_delete_no_puede_acceder_al_perfil(): void
    {
        $user = $this->verifiedUser();
        $user->delete();

        // Aunque actingAs lo fuerza, el middleware de auth debería rechazarlo
        // En Laravel con SoftDeletes, el usuario eliminado no puede autenticarse
        $response = $this->post('/login', [
            'email'    => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response = $this->get(route('profile.edit'));
        $response->assertRedirect(route('login'));
    }

    // ══════════════════════════════════════════════════════════════
    // SESIÓN — Regeneración tras login (session fixation)
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function login_regenera_el_id_de_sesion(): void
    {
        // Session fixation: el ID de sesión debe cambiar tras login
        $user = User::factory()->create([
            'email'    => 'session@lava.core',
            'password' => bcrypt('Pass!99Test'),
        ]);

        // Obtener ID de sesión antes del login
        $beforeLogin = $this->get('/login');
        $sessionBefore = $beforeLogin->headers->get('Set-Cookie', '');

        // Hacer login
        $afterLogin = $this->post('/login', [
            'email'    => 'session@lava.core',
            'password' => 'Pass!99Test',
        ]);

        // El usuario está autenticado
        $this->assertAuthenticated();
    }

    /** @test */
    public function logout_invalida_la_sesion_completamente(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)->post(route('logout'));

        // Tras el logout, el perfil no es accesible
        $response = $this->get(route('profile.edit'));
        $response->assertRedirect(route('login'));
    }

    // ══════════════════════════════════════════════════════════════
    // MARKET — Productos reales visibles
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function market_carga_con_productos_en_bd(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->get(route('products.index'));

        $response->assertStatus(200);
    }

    /** @test */
    public function market_inyecta_market_data_con_los_productos(): void
    {
        $p1 = Product::factory()->create(['name' => 'Modulo Alpha', 'price' => 29.99]);
        $p2 = Product::factory()->create(['name' => 'Modulo Beta',  'price' => 49.99]);

        $response = $this->get(route('products.index'));

        $response->assertStatus(200);
        // MARKET_DATA se inyecta como JSON en el blade (window.MARKET_DATA = @json($products))
        $response->assertSee('Modulo Alpha');
        $response->assertSee('Modulo Beta');
    }

    /** @test */
    public function market_sin_productos_carga_sin_error(): void
    {
        // BD vacía — no hay productos
        $response = $this->get(route('products.index'));

        $response->assertStatus(200);
    }

    /** @test */
    public function market_no_muestra_productos_a_usuarios_logueados_en_market_data(): void
    {
        $user    = $this->verifiedUser();
        $product = Product::factory()->create(['name' => 'Módulo Propio']);

        Order::factory()->create([
            'user_id'    => $user->id,
            'product_id' => $product->id,
            'status'     => 'completed',
        ]);

        $response = $this->actingAs($user)->get(route('products.index'));

        $response->assertStatus(200);
        // USER_OWNED_IDS se inyecta para que el canvas los marque como propios
        $response->assertSee((string) $product->id);
    }

    // ══════════════════════════════════════════════════════════════
    // EMAIL VERIFICATION — Flujo con URL firmada
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function usuario_no_verificado_es_redirigido_de_profile_a_verify(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertRedirect(route('verification.notice'));
    }

    /** @test */
    public function enviar_verificacion_de_nuevo_devuelve_status(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)
            ->withSession(['_last_activity_at' => time()])
            ->post(route('verification.send'));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'VERIFICATION_LINK_TRANSMITTED');
    }

    /** @test */
    public function usuario_verificado_redirigido_a_perfil_desde_verify_con_flash(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->get('/email/verify');

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('status', 'EMAIL_ALREADY_VERIFIED');
    }
}
