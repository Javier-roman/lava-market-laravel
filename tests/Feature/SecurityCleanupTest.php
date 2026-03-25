<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * LAVA_SECURITY_CLEANUP_TESTS
 *
 * Verifica el comando security:cleanup:
 * - Elimina activity_logs con más de 90 días
 * - Conserva activity_logs con menos de 90 días
 * - Elimina failed orders con más de 30 días
 * - Conserva completed orders aunque sean viejas
 * - Conserva failed orders con menos de 30 días
 * - El comando es idempotente
 */
class SecurityCleanupTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────────

    private function createLog(string $event, int $daysAgo): ActivityLog
    {
        $log = new ActivityLog();
        $log->user_id     = null;
        $log->event       = $event;
        $log->description = "Test event {$event}";
        $log->ip_address  = '127.0.0.1';
        $log->user_agent  = 'TestAgent';
        $timestamp = now()->subDays($daysAgo);
        $log->created_at  = $timestamp;
        $log->updated_at  = $timestamp;
        $log->save();
        return $log;
    }

    private function createOrder(string $status, int $daysAgo): Order
    {
        $order = Order::factory()->create(['status' => $status]);
        $timestamp = now()->subDays($daysAgo);
        $order->created_at = $timestamp;
        $order->updated_at = $timestamp;
        $order->save();
        return $order;
    }

    // ──────────────────────────────────────────────────────────────
    // ACTIVITY LOGS
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function old_activity_log_91_days_is_deleted(): void
    {
        $old = $this->createLog('login_failed', 91);

        $this->artisan('security:cleanup')->assertSuccessful();

        $this->assertDatabaseMissing('activity_logs', ['id' => $old->id]);
    }

    /** @test */
    public function recent_activity_log_89_days_is_not_deleted(): void
    {
        $recent = $this->createLog('login', 89);

        $this->artisan('security:cleanup')->assertSuccessful();

        $this->assertDatabaseHas('activity_logs', ['id' => $recent->id]);
    }

    // ──────────────────────────────────────────────────────────────
    // ORDERS
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function old_failed_order_31_days_is_deleted(): void
    {
        $old = $this->createOrder('failed', 31);

        $this->artisan('security:cleanup')->assertSuccessful();

        $this->assertDatabaseMissing('orders', ['id' => $old->id]);
    }

    /** @test */
    public function old_completed_order_31_days_is_not_deleted(): void
    {
        $old = $this->createOrder('completed', 31);

        $this->artisan('security:cleanup')->assertSuccessful();

        $this->assertDatabaseHas('orders', ['id' => $old->id]);
    }

    /** @test */
    public function recent_failed_order_29_days_is_not_deleted(): void
    {
        $recent = $this->createOrder('failed', 29);

        $this->artisan('security:cleanup')->assertSuccessful();

        $this->assertDatabaseHas('orders', ['id' => $recent->id, 'deleted_at' => null]);
    }

    // ──────────────────────────────────────────────────────────────
    // IDEMPOTENCY
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function running_command_twice_is_idempotent(): void
    {
        // Create records that should be cleaned
        $oldLog   = $this->createLog('login_failed', 91);
        $oldOrder = $this->createOrder('failed', 31);

        // First run
        $this->artisan('security:cleanup')->assertSuccessful();

        // Second run — should succeed without errors even though records are gone
        $this->artisan('security:cleanup')->assertSuccessful();

        // Records still absent
        $this->assertDatabaseMissing('activity_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseMissing('orders', ['id' => $oldOrder->id]);
    }
}
