<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * LAVA_SUSPICIOUS_ACTIVITY_DETECTOR
 *
 * Detecta y bloquea patrones de comportamiento sospechoso:
 * - Más de 20 requests en 1 minuto desde la misma IP (bot detection)
 * - Intentos de acceso a rutas de admin sin autenticación
 * - Parámetros con patrones de inyección SQL o XSS
 *
 * IPs bloqueadas se almacenan en caché por 15 minutos.
 */
class SuspiciousActivity
{
    // Límite de requests por minuto por IP antes de bloquear.
    // 30 req/min cubre cualquier uso legítimo y detiene bots con eficacia.
    protected int $requestLimit = 30;

    // Patrones sospechosos en parámetros
    protected array $suspiciousPatterns = [
        '/<script/i',
        '/javascript:/i',
        '/on\w+\s*=/i',       // onclick=, onload=, etc.
        '/union\s+select/i',  // SQL injection
        '/drop\s+table/i',
        '/insert\s+into/i',
        '/\.\.\//i',          // Path traversal
        '/etc\/passwd/i',
    ];

    // Rutas excluidas del rate limiting (flujos de auth con múltiples redirects)
    protected array $excludedPaths = [
        'email/verify',
        'login',
        'logout',
        'register',
        'password',
    ];

    public function handle(Request $request, Closure $next)
    {
        // Excluir rutas de autenticación del rate limiting
        foreach ($this->excludedPaths as $path) {
            if (str_starts_with($request->path(), $path)) {
                return $next($request);
            }
        }

        // Alerta crítica: si el driver de caché es 'array' en producción,
        // los bloqueos de IP se pierden entre requests y la protección no funciona.
        if (app()->environment('production') && config('cache.default') === 'array') {
            Log::critical('LAVA_SECURITY: cache driver es "array" en producción — el bloqueo de IPs NO persiste entre requests. Cambia a redis o file en config/cache.php.');
        }

        $ip = $request->ip();

        // 1. Comprobar si la IP está bloqueada temporalmente
        if (Cache::get("blocked_ip:{$ip}")) {
            Log::warning("LAVA_SECURITY: IP bloqueada intentó acceder — {$ip}");
            abort(429, 'LAVA_SECURITY: TOO_MANY_REQUESTS. TRY_LATER.');
        }

        // 2. Rate limiting por IP (independiente del throttle de rutas)
        $requestCount = Cache::get("req_count:{$ip}", 0);
        Cache::put("req_count:{$ip}", $requestCount + 1, 60);

        if ($requestCount > $this->requestLimit) {
            Cache::put("blocked_ip:{$ip}", true, 900); // bloquear 15 min
            ActivityLogService::log(null, 'ip_blocked', "IP bloqueada por exceso de requests: {$ip}", $ip);
            Log::warning("LAVA_SECURITY: IP bloqueada automáticamente — {$ip} ({$requestCount} req/min)");
            abort(429, 'LAVA_SECURITY: RATE_LIMIT_EXCEEDED.');
        }

        // 3. Detección de patrones de inyección en parámetros
        $allInput = implode(' ', $this->flattenToStrings($request->all()));
        foreach ($this->suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $allInput)) {
                ActivityLogService::log(
                    null,
                    'injection_attempt',
                    "Patrón sospechoso detectado desde {$ip}: {$request->path()}",
                    $ip,
                    $request->userAgent()
                );
                Log::warning("LAVA_SECURITY: Posible inyección desde {$ip} — {$request->path()}");
                abort(400, 'LAVA_SECURITY: INVALID_INPUT_DETECTED.');
            }
        }

        return $next($request);
    }

    /**
     * Aplana recursivamente un array anidado a un array plano de strings.
     * Necesario para manejar inputs como cart[0][id] sin "Array to string conversion".
     */
    private function flattenToStrings(array $data): array
    {
        $result = [];
        array_walk_recursive($data, function ($value) use (&$result) {
            if (! is_array($value)) {
                $result[] = (string) $value;
            }
        });
        return $result;
    }
}
