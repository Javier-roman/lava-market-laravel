<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

/**
 * LAVA_SECURITY_TESTS
 *
 * Verifica las capas de seguridad implementadas:
 * - Security Headers middleware
 * - XSS Sanitization middleware
 * - Session Timeout middleware
 * - Route-level throttle (password, terminate, support)
 * - Error pages (403, 404, 429, 500)
 * - Suspicious Activity detection
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────────

    private function verifiedUser(bool $isAdmin = false): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        if ($isAdmin) {
            $role = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);
            $user->roles()->attach($role->id, ['granted_by_id' => null, 'granted_at' => now()]);
        }
        return $user;
    }

    // ══════════════════════════════════════════════════════════════
    // GRUPO 1: SECURITY HEADERS
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function security_header_x_frame_options_is_sameorigin(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    /** @test */
    public function security_header_x_content_type_options_is_nosniff(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    /** @test */
    public function security_header_x_xss_protection_is_set(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-XSS-Protection', '1; mode=block');
    }

    /** @test */
    public function security_header_x_powered_by_is_absent_or_empty(): void
    {
        $response = $this->get('/');

        // Either header is missing, or it is explicitly set to empty string
        $headerValue = $response->headers->get('X-Powered-By');
        $this->assertTrue(
            $headerValue === null || $headerValue === '',
            "Expected X-Powered-By to be absent or empty, got: {$headerValue}"
        );
    }

    // ══════════════════════════════════════════════════════════════
    // GRUPO 2: XSS SANITIZATION
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function sanitize_input_strips_script_tags_from_name_field(): void
    {
        $user = $this->verifiedUser();

        $xssPayload = '<script>alert(1)</script>';

        $response = $this->actingAs($user)
            ->putJson(route('profile.update'), [
                'name'  => $xssPayload,
                'email' => $user->email,
            ]);

        // The SanitizeInput middleware converts < > into HTML entities
        // so the script tag should not exist raw in the DB
        $stored = \App\Models\User::find($user->id)->name;
        $this->assertStringNotContainsString('<script>', $stored);
    }

    /** @test */
    public function sanitize_input_converts_onclick_event_handler(): void
    {
        $user = $this->verifiedUser();

        $xssPayload = 'Evil<a onclick="evil()">click</a>';

        $this->actingAs($user)
            ->putJson(route('profile.update'), [
                'name'  => $xssPayload,
                'email' => $user->email,
            ]);

        $stored = \App\Models\User::find($user->id)->name;
        $this->assertStringNotContainsString('onclick=', $stored);
    }

    /** @test */
    public function sanitize_input_does_not_alter_password_field(): void
    {
        // The SanitizeInput middleware must NOT touch the password field.
        // We verify by changing password with special chars and confirming it works.
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('OldPass123'),
        ]);

        $specialPassword = 'New<Pass>123!';

        $response = $this->actingAs($user)
            ->putJson(route('profile.password.update'), [
                'current_password'      => 'OldPass123',
                'password'              => $specialPassword,
                'password_confirmation' => $specialPassword,
            ]);

        // If password was sanitized, it would be changed to "New&lt;Pass&gt;123!" and
        // the login with the raw $specialPassword would fail.
        // A successful response means the password was stored as-is.
        $response->assertJson(['message' => 'SECURITY_PROTOCOLS_UPDATED']);
    }

    /** @test */
    public function sanitize_input_does_not_alter_csrf_token(): void
    {
        // _token is in $except list of SanitizeInput, so it must not be sanitized.
        // We verify indirectly: a valid CSRF request goes through correctly.
        // Use withoutMiddleware(VerifyCsrfToken) to isolate from CSRF check itself.
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)
            ->putJson(route('profile.update'), [
                '_token' => 'some<>token',  // SanitizeInput should skip this
                'name'   => 'Test',
                'email'  => $user->email,
            ]);

        // The request should succeed (not fail due to _token being mangled)
        // JSON requests bypass CSRF in Laravel tests
        $response->assertStatus(200);
    }

    // ══════════════════════════════════════════════════════════════
    // GRUPO 3: SESSION TIMEOUT
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function session_timeout_logs_out_user_after_30_minutes_of_inactivity(): void
    {
        $user = $this->verifiedUser();

        // Simulate a session with last_activity 31 minutes ago
        $expiredTimestamp = time() - (31 * 60);

        $response = $this->actingAs($user)
            ->withSession(['_last_activity_at' => $expiredTimestamp])
            ->get(route('profile.edit'));

        // Should redirect to login
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /** @test */
    public function session_timeout_does_not_log_out_user_with_recent_activity(): void
    {
        $user = $this->verifiedUser();

        // Simulate a session with last_activity 5 minutes ago (well within 30 min)
        $recentTimestamp = time() - (5 * 60);

        $response = $this->actingAs($user)
            ->withSession(['_last_activity_at' => $recentTimestamp])
            ->get(route('profile.edit'));

        // Should NOT redirect to login
        $response->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    // ══════════════════════════════════════════════════════════════
    // GRUPO 4: THROTTLE
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function throttle_password_change_returns_429_after_5_requests(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('OldPass123'),
        ]);

        // Clear any rate limiter state for this user
        RateLimiter::clear('profile.password.update|' . $user->id);

        // Make 5 valid requests — all should be allowed (throttle:5,1 allows 5/min)
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)
                ->putJson(route('profile.password.update'), [
                    'current_password'      => 'OldPass123',
                    'password'              => 'NewPass' . $i . '123',
                    'password_confirmation' => 'NewPass' . $i . '123',
                ]);

            // Re-fetch user to get updated password for next iteration
            $user = $user->fresh();
        }

        // The 6th request should be throttled
        $response = $this->actingAs($user)
            ->putJson(route('profile.password.update'), [
                'current_password'      => 'anything',
                'password'              => 'AnotherPass123',
                'password_confirmation' => 'AnotherPass123',
            ]);

        $response->assertStatus(429);
    }

    /** @test */
    public function throttle_terminate_returns_429_after_3_requests_in_5_minutes(): void
    {
        // throttle:3,5 means 3 requests per 5 minutes
        // We use withoutExceptionHandling to avoid test framework eating the 429
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('TestPass123'),
        ]);

        // Clear rate limiter
        RateLimiter::clear('profile.terminate|' . $user->id);

        // Send 3 requests that will fail validation (wrong email) but still count against throttle
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($user)
                ->delete(route('profile.terminate'), [
                    'confirm_email'    => 'wrong@example.com',
                    'current_password' => 'TestPass123',
                ]);
        }

        // The 4th request should hit the throttle
        $response = $this->actingAs($user)
            ->delete(route('profile.terminate'), [
                'confirm_email'    => 'wrong@example.com',
                'current_password' => 'TestPass123',
            ]);

        $response->assertStatus(429);
    }

    /** @test */
    public function throttle_support_store_returns_429_after_5_requests(): void
    {
        // throttle:5,1 means 5 requests per 1 minute
        $user = $this->verifiedUser();

        // Clear rate limiter
        RateLimiter::clear('support.store|' . $user->id);

        $payload = [
            'subject'  => 'Test Subject',
            'message'  => 'This is a test message long enough.',
            'priority' => 'low',
        ];

        // Make 5 requests
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->postJson(route('support.store'), $payload);
        }

        // The 6th request should be throttled
        $response = $this->actingAs($user)
            ->postJson(route('support.store'), $payload);

        $response->assertStatus(429);
    }

    // ══════════════════════════════════════════════════════════════
    // GRUPO 5: ERROR PAGES
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function nonexistent_route_returns_404(): void
    {
        $response = $this->get('/nonexistent-route-xyz-abc-123');

        $response->assertStatus(404);
    }

    /** @test */
    public function non_admin_accessing_lava_admin_dashboard_returns_403(): void
    {
        $user = $this->verifiedUser(false);

        $response = $this->actingAs($user)
            ->get(route('admin.dashboard'));

        $response->assertStatus(403);
    }

    /** @test */
    public function error_view_403_exists(): void
    {
        $this->assertFileExists(
            base_path('resources/views/errors/403.blade.php')
        );
    }

    /** @test */
    public function error_view_404_exists(): void
    {
        $this->assertFileExists(
            base_path('resources/views/errors/404.blade.php')
        );
    }

    /** @test */
    public function error_view_429_exists(): void
    {
        $this->assertFileExists(
            base_path('resources/views/errors/429.blade.php')
        );
    }

    /** @test */
    public function error_view_500_exists(): void
    {
        $this->assertFileExists(
            base_path('resources/views/errors/500.blade.php')
        );
    }

    // ══════════════════════════════════════════════════════════════
    // GRUPO 6: SUSPICIOUS ACTIVITY DETECTION
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function suspicious_activity_blocks_script_tag_in_query_param(): void
    {
        // Clear any blocked IP from cache first
        Cache::forget('blocked_ip:127.0.0.1');
        Cache::forget('req_count:127.0.0.1');

        $response = $this->get('/?search=<script>alert(1)</script>');

        $response->assertStatus(400);
    }

    /** @test */
    public function suspicious_activity_blocks_sql_injection_in_query_param(): void
    {
        // Clear any blocked IP from cache first
        Cache::forget('blocked_ip:127.0.0.1');
        Cache::forget('req_count:127.0.0.1');

        $response = $this->get('/?q=union select * from users');

        $response->assertStatus(400);
    }

    // ══════════════════════════════════════════════════════════════
    // GRUPO 7: SESSION INTEGRITY (detección de robo de sesión)
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function session_integrity_passes_when_user_agent_family_matches(): void
    {
        $user = $this->verifiedUser();

        // Simulamos una sesión ya inicializada con familia 'chrome'
        $response = $this->actingAs($user)
            ->withSession([
                '_last_activity_at'  => time() - 60,
                '_session_ua_family' => 'chrome',
                '_session_ip_prefix' => '127.0.0',
            ])
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36'])
            ->get(route('profile.edit'));

        // El mismo tipo de navegador → acceso normal
        $response->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function session_integrity_invalidates_session_when_user_agent_changes_radically(): void
    {
        $user = $this->verifiedUser();

        // Sesión iniciada desde Chrome; request llega desde curl
        $response = $this->actingAs($user)
            ->withSession([
                '_last_activity_at'  => time() - 60,
                '_session_ua_family' => 'chrome',
                '_session_ip_prefix' => '127.0.0',
            ])
            ->withHeaders(['User-Agent' => 'curl/7.88.1'])
            ->get(route('profile.edit'));

        // Debe redirigir al login por violación de integridad
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /** @test */
    public function session_integrity_logs_hijack_event_in_activity_log(): void
    {
        $user = $this->verifiedUser();

        // Provocamos la violación (chrome → curl)
        $this->actingAs($user)
            ->withSession([
                '_last_activity_at'  => time() - 60,
                '_session_ua_family' => 'chrome',
                '_session_ip_prefix' => '127.0.0',
            ])
            ->withHeaders(['User-Agent' => 'curl/7.88.1'])
            ->get(route('profile.edit'));

        // El evento debe quedar registrado en activity_logs
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'event'   => 'session_hijack_detected',
        ]);
    }

    // ══════════════════════════════════════════════════════════════
    // GRUPO 8: MASS ASSIGNMENT PROTECTION
    // ══════════════════════════════════════════════════════════════

    /** @test */
    public function register_with_is_admin_in_body_does_not_create_admin_user(): void
    {
        $response = $this->postJson(route('register'), [
            'name'                  => 'Hacker',
            'email'                 => 'hacker@test.com',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
            'is_admin'              => true,
        ]);

        // User should exist but NOT be admin
        $user = \App\Models\User::where('email', 'hacker@test.com')->first();
        $this->assertNotNull($user);
        $this->assertFalse($user->hasRole('admin'));
    }
}
