<?php
namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\EntropyPool;
use App\Models\EntropyUsage;
use App\Models\Order;
use App\Models\SecurityIncident;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SecurityCleanup extends Command
{
    protected $signature = 'security:cleanup';
    protected $description = 'Limpia datos sensibles expirados del sistema';

    public function handle(): int
    {
        $summary = [];

        // 1. Delete activity_logs older than 90 days
        try {
            $deleted = ActivityLog::where('created_at', '<', now()->subDays(90))->delete();
            $summary['activity_logs'] = $deleted;
        } catch (\Throwable $e) {
            Log::error("SECURITY_CLEANUP: activity_logs — {$e->getMessage()}");
            $summary['activity_logs'] = 0;
        }

        // 2. Hard-delete failed orders older than 30 days (sensitive data must be fully removed)
        try {
            $deleted = Order::where('status', 'failed')
                ->where('created_at', '<', now()->subDays(30))
                ->forceDelete();
            $summary['failed_orders'] = $deleted;
        } catch (\Throwable $e) {
            Log::error("SECURITY_CLEANUP: failed_orders — {$e->getMessage()}");
            $summary['failed_orders'] = 0;
        }

        // 3. Delete stale sessions (table 'sessions', last_activity older than 24h)
        try {
            $cutoff = now()->subHours(24)->timestamp;
            $deleted = DB::table('sessions')
                ->where('last_activity', '<', $cutoff)
                ->delete();
            $summary['sessions'] = $deleted;
        } catch (\Throwable $e) {
            // Sessions table may not exist in all environments
            Log::warning("SECURITY_CLEANUP: sessions — {$e->getMessage()}");
            $summary['sessions'] = 0;
        }

        // 4. Blocked IPs cache flush
        // Note: selective Cache::forget('blocked_ip:*') only works with tagged caches
        // (Redis with tags). With file/array driver there is no wildcard flush.
        // We log this limitation instead of doing a full Cache::flush().
        Log::info('SECURITY_CLEANUP: blocked_ip cache keys require manual flush or Redis tags for selective removal.');

        // 5. Purgar entropy_pools expirados (TTL 30 días)
        try {
            $deleted = EntropyPool::where('expires_at', '<', now())->delete();
            $summary['entropy_pools_expired'] = $deleted;
        } catch (\Throwable $e) {
            Log::error("SECURITY_CLEANUP: entropy_pools — {$e->getMessage()}");
            $summary['entropy_pools_expired'] = 0;
        }

        // 6. Purgar entropy_usage huérfanos (pool_id null y más de 90 días)
        try {
            $deleted = EntropyUsage::whereNull('pool_id')
                ->where('created_at', '<', now()->subDays(90))
                ->delete();
            $summary['entropy_usage_orphans'] = $deleted;
        } catch (\Throwable $e) {
            Log::error("SECURITY_CLEANUP: entropy_usage — {$e->getMessage()}");
            $summary['entropy_usage_orphans'] = 0;
        }

        // 7. Purgar security_incidents resueltos de más de 90 días
        try {
            $deleted = SecurityIncident::whereNotNull('resolved_at')
                ->where('resolved_at', '<', now()->subDays(90))
                ->delete();
            $summary['security_incidents_resolved'] = $deleted;
        } catch (\Throwable $e) {
            Log::error("SECURITY_CLEANUP: security_incidents — {$e->getMessage()}");
            $summary['security_incidents_resolved'] = 0;
        }

        Log::info('SECURITY_CLEANUP completed', $summary);

        $this->info("SECURITY_CLEANUP done: " . json_encode($summary));

        return Command::SUCCESS;
    }
}
