<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * LAVA_ACTIVITY_LOG_SERVICE
 *
 * Registra eventos de seguridad y actividad del usuario.
 * Los fallos de log nunca interrumpen el flujo principal.
 */
class ActivityLogService
{
    public static function log(
        ?int    $userId,
        string  $event,
        string  $description = '',
        ?string $ip          = null,
        ?string $userAgent   = null
    ): void {
        try {
            // Sanitize to prevent log injection
            $description = str_replace(["\n", "\r", "\t"], ' ', $description);
            $ip = ($ip !== null && filter_var($ip, FILTER_VALIDATE_IP)) ? $ip : ($ip !== null ? 'INVALID_IP' : null);

            ActivityLog::create([
                'user_id'     => $userId,
                'event'       => $event,
                'description' => $description,
                'ip_address'  => $ip,
                'user_agent'  => $userAgent,
            ]);
        } catch (\Throwable $e) {
            Log::error("ACTIVITY_LOG_FAIL: {$e->getMessage()}");
        }
    }

    /**
     * Registra un evento desde un Request HTTP (captura IP y User-Agent automáticamente).
     */
    public static function logRequest(Request $request, ?int $userId, string $event, string $description = ''): void
    {
        static::log(
            userId:      $userId,
            event:       $event,
            description: $description,
            ip:          $request->ip(),
            userAgent:   $request->userAgent(),
        );
    }
}
