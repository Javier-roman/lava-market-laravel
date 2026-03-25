<?php

namespace Tests\Feature\UX;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BLOCK 5 — USER FEEDBACK TEST
 *
 * Verifies UX feedback mechanisms: form error preservation,
 * success messages, HTTP error codes, and account termination.
 */
class UserFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attrs));
    }

    // ──────────────────────────────────────────────
    // FORM ERROR STATE PRESERVATION
    // ──────────────────────────────────────────────

    /** @test */
    public function login_fallido_conserva_el_email_en_el_formulario(): void
    {
        // AuthController::login() uses withErrors()->onlyInput('email')
        // which preserves old input for the 'email' field.
        // assertSessionHasOldInput() is not available in Laravel 9 test responses;
        // we verify via session('_old_input') directly.
        $response = $this->post('/login', [
            'email'    => 'user@lava.core',
            'password' => 'WrongPassword!99',
        ]);

        $response->assertSessionHasErrors('email');

        // Verify old input is preserved in the session
        $oldInput = session('_old_input');
        $this->assertArrayHasKey('email', $oldInput);
        $this->assertEquals('user@lava.core', $oldInput['email']);
    }

    /** @test */
    public function registro_fallido_conserva_nombre_y_email(): void
    {
        // Register with a duplicate email — should preserve old input.
        // Use regular post() (not postJson()) to test session old input.
        User::factory()->create(['email' => 'taken@lava.core']);

        $response = $this->post('/register', [
            'name'                  => 'My Node Name',
            'email'                 => 'taken@lava.core', // duplicate
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
        ]);

        $response->assertSessionHasErrors('email');

        // Verify old input is preserved in the session
        $oldInput = session('_old_input');
        $this->assertArrayHasKey('name', $oldInput);
        $this->assertArrayHasKey('email', $oldInput);
        $this->assertEquals('My Node Name', $oldInput['name']);
        $this->assertEquals('taken@lava.core', $oldInput['email']);
    }

    // ──────────────────────────────────────────────
    // PASSWORD RESET FEEDBACK
    // ──────────────────────────────────────────────

    /** @test */
    public function forgot_password_muestra_confirmacion_al_usuario(): void
    {
        // AuthController::sendResetLink() always redirects back with session status
        $response = $this->post('/forgot-password', [
            'email' => 'anyuser@lava.core',
        ]);

        // Regardless of whether email exists, a redirect with session status occurs
        $response->assertRedirect();
        $response->assertSessionHas('status');
    }

    // ──────────────────────────────────────────────
    // SUCCESS MESSAGES
    // ──────────────────────────────────────────────

    /** @test */
    public function perfil_actualizado_devuelve_mensaje_de_exito(): void
    {
        // ProfileController::update() returns JSON {'message': 'IDENTITY_SYNC_COMPLETE'}
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->putJson(route('profile.update'), [
            'name'  => 'Updated Name',
            'email' => $user->email,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'IDENTITY_SYNC_COMPLETE']);
    }

    /** @test */
    public function password_actualizada_devuelve_mensaje_de_exito(): void
    {
        // ProfileController::updatePassword() returns JSON {'message': 'SECURITY_PROTOCOLS_UPDATED'}
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('OldPass!99x'),
        ]);

        $response = $this->actingAs($user)->putJson(route('profile.password.update'), [
            'current_password'      => 'OldPass!99x',
            'password'              => 'NewStr0ng!Pass#88',
            'password_confirmation' => 'NewStr0ng!Pass#88',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'SECURITY_PROTOCOLS_UPDATED']);
    }

    /** @test */
    public function ticket_creado_devuelve_mensaje_y_ticket_id(): void
    {
        // SupportController::store() returns JSON {'message': ..., 'ticket_id': ...}
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->postJson(route('support.store'), [
            'subject'  => 'Feedback Test Ticket',
            'message'  => 'Testing ticket creation feedback message.',
            'priority' => 'low',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['message', 'ticket_id']);
    }

    // ──────────────────────────────────────────────
    // HTTP ERROR CODES (not 500s)
    // ──────────────────────────────────────────────

    /** @test */
    public function intentar_descargar_sin_comprar_da_403_no_500(): void
    {
        // ProfileController::downloadAsset() calls abort(403) when no completed order
        $user    = $this->verifiedUser();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->get(route('profile.download', $product->id));

        // Should be 403, not 500
        $response->assertStatus(403);
    }

    /** @test */
    public function ruta_inexistente_da_404_no_500(): void
    {
        $response = $this->get('/this-route-does-not-exist-anywhere');
        $response->assertStatus(404);
    }

    // ──────────────────────────────────────────────
    // AUTH REDIRECTS
    // ──────────────────────────────────────────────

    /** @test */
    public function acceso_sin_autenticar_a_perfil_redirige_con_intension(): void
    {
        // Unauthenticated access to profile should redirect to /login
        $response = $this->get(route('profile.edit'));
        $response->assertRedirect(route('login'));
    }

    // ──────────────────────────────────────────────
    // ACCOUNT TERMINATION
    // ──────────────────────────────────────────────

    /** @test */
    public function terminar_cuenta_correctamente_redirige_al_home(): void
    {
        // ProfileController::destroy() redirects to '/' on success
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'email'             => 'terminate@lava.core',
            'password'          => bcrypt('Str0ng!Pass#99'),
        ]);

        $response = $this->actingAs($user)->delete(route('profile.terminate'), [
            'confirm_email'    => 'terminate@lava.core',
            'current_password' => 'Str0ng!Pass#99',
        ]);

        $response->assertRedirect('/');
    }

    /** @test */
    public function error_de_validacion_en_terminate_no_borra_la_cuenta(): void
    {
        // Sending wrong email in confirm_email should fail validation,
        // leaving the account intact
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'email'             => 'nodekeeper@lava.core',
            'password'          => bcrypt('Str0ng!Pass#99'),
        ]);

        $response = $this->actingAs($user)->delete(route('profile.terminate'), [
            'confirm_email'    => 'wrongemail@lava.core', // Doesn't match
            'current_password' => 'Str0ng!Pass#99',
        ]);

        // Validation error should not delete the user
        $this->assertDatabaseHas('users', ['email' => 'nodekeeper@lava.core']);
        $this->assertNotNull(User::where('email', 'nodekeeper@lava.core')->first());
    }

    // ──────────────────────────────────────────────
    // ADMIN PANEL
    // ──────────────────────────────────────────────

    /** @test */
    public function admin_panel_carga_sin_errores(): void
    {
        // GET /lava-admin/dashboard as admin → 200
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $role  = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);
        $admin->roles()->attach($role->id, ['granted_by_id' => null, 'granted_at' => now()]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
    }
}
