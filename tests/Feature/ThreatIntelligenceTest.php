<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_THREAT_INTELLIGENCE_TESTS
 *
 * Verifica el método securityAlerts() de AnalyticsService:
 * - Devuelve las 6 claves esperadas
 * - Agrupa correctamente los login_failed por IP
 * - Detecta alertas críticas recientes
 * - No detecta alertas críticas antiguas
 */
class ThreatIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    private AnalyticsService $analytics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->analytics = new AnalyticsService();
    }

    // ──────────────────────────────────────────────────────────────
    // ESTRUCTURA
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function security_alerts_returns_all_expected_keys(): void
    {
        $alerts = $this->analytics->securityAlerts();

        $this->assertArrayHasKey('login_failed_by_ip', $alerts);
        $this->assertArrayHasKey('blocked_ips', $alerts);
        $this->assertArrayHasKey('injection_attempts', $alerts);
        $this->assertArrayHasKey('suspicious_password_changes', $alerts);
        $this->assertArrayHasKey('bots_detected', $alerts);
        $this->assertArrayHasKey('has_critical_alerts', $alerts);
    }

    // ──────────────────────────────────────────────────────────────
    // LOGIN FAILURES BY IP
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function five_login_failures_from_same_ip_appear_in_login_failed_by_ip(): void
    {
        $ip = '192.168.1.100';

        // Create 5 login_failed events from the same IP in the last 24h
        for ($i = 0; $i < 5; $i++) {
            ActivityLog::create([
                'user_id'     => null,
                'event'       => 'login_failed',
                'description' => 'Login fallido',
                'ip_address'  => $ip,
                'user_agent'  => 'TestAgent',
                'created_at'  => now()->subMinutes(30),
            ]);
        }

        $alerts = $this->analytics->securityAlerts();

        $this->assertNotEmpty($alerts['login_failed_by_ip']);

        $found = collect($alerts['login_failed_by_ip'])->firstWhere('ip_address', $ip);
        $this->assertNotNull($found, "IP {$ip} should appear in login_failed_by_ip");
        $this->assertEquals(5, $found['attempts']);
    }

    // ──────────────────────────────────────────────────────────────
    // CRITICAL ALERTS
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function recent_injection_attempt_triggers_has_critical_alerts(): void
    {
        // injection_attempt within the last 2 hours → has_critical_alerts = true
        ActivityLog::create([
            'user_id'     => null,
            'event'       => 'injection_attempt',
            'description' => 'SQL injection detected',
            'ip_address'  => '10.0.0.1',
            'user_agent'  => 'attacker',
            'created_at'  => now()->subMinutes(30),
        ]);

        $alerts = $this->analytics->securityAlerts();

        $this->assertTrue($alerts['has_critical_alerts']);
    }

    /** @test */
    public function injection_attempt_older_than_2_hours_does_not_trigger_has_critical_alerts(): void
    {
        // injection_attempt from 3 hours ago → has_critical_alerts = false
        // Use forceCreate to ensure created_at is persisted as specified
        $log = new ActivityLog();
        $log->user_id     = null;
        $log->event       = 'injection_attempt';
        $log->description = 'Old SQL injection attempt';
        $log->ip_address  = '10.0.0.2';
        $log->user_agent  = 'attacker';
        $log->created_at  = now()->subHours(3);
        $log->updated_at  = now()->subHours(3);
        $log->save();

        $alerts = $this->analytics->securityAlerts();

        $this->assertFalse($alerts['has_critical_alerts']);
    }
}
