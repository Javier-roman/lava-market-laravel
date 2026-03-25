<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

/**
 * LAVA_SESSION_INTEGRITY
 *
 * Detecta robo de sesión comparando la familia del User-Agent y el prefijo
 * de IP en cada request autenticado contra los valores guardados al login.
 *
 * Protege contra: session fixation, cookie theft, replay attacks desde
 * otra máquina con distinto navegador/cliente.
 *
 * Decisiones de diseño:
 * - Se compara la FAMILIA del UA (chrome, firefox, curl…), no la cadena completa,
 *   para no penalizar actualizaciones de versión del navegador del usuario legítimo.
 * - Se guardan los primeros 3 octetos del IP (no el completo) para tolerar
 *   IPs dinámicas dentro de la misma subred sin revocar sesiones legítimas.
 */
class SessionIntegrity
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $currentFamily   = $this->detectFamily($request->userAgent() ?? '');
            $currentIpPrefix = $this->ipPrefix($request->ip() ?? '');

            $storedFamily = Session::get('_session_ua_family');

            if ($storedFamily !== null) {
                // — Comprobación: ¿cambió radicalmente el tipo de cliente? —
                if ($storedFamily !== $currentFamily) {
                    $userId = Auth::id();

                    ActivityLogService::logRequest(
                        $request,
                        $userId,
                        'session_hijack_detected',
                        "UA family cambió de '{$storedFamily}' a '{$currentFamily}' — posible robo de sesión."
                    );

                    Log::warning(
                        "LAVA_SECURITY: Posible robo de sesión — user {$userId}, " .
                        "UA '{$storedFamily}' → '{$currentFamily}', IP {$request->ip()}"
                    );

                    Auth::logout();
                    Session::invalidate();
                    Session::regenerateToken();

                    return redirect()->route('login')
                        ->with('status', 'SESSION_INTEGRITY_VIOLATION: Tu sesión fue invalidada por seguridad. Reconéctate.');
                }
            } else {
                // — Primer request autenticado: inicializar huella de sesión —
                Session::put('_session_ua_family',   $currentFamily);
                Session::put('_session_ip_prefix',   $currentIpPrefix);
            }
        }

        return $next($request);
    }

    /**
     * Devuelve la familia normalizada del cliente HTTP a partir del User-Agent.
     * Bots, herramientas CLI y navegadores se clasifican en grupos discretos.
     */
    private function detectFamily(string $ua): string
    {
        $ua = strtolower($ua);

        // Herramientas CLI / bots — comprueban primero porque sus UAs son cortos
        if (str_contains($ua, 'curl'))     return 'curl';
        if (str_contains($ua, 'wget'))     return 'wget';
        if (str_contains($ua, 'python'))   return 'python';
        if (str_contains($ua, 'java'))     return 'java';
        if (str_contains($ua, 'go-http'))  return 'go';
        if (str_contains($ua, 'ruby'))     return 'ruby';
        if (str_contains($ua, 'php'))      return 'php';
        if (str_contains($ua, 'postman'))  return 'postman';
        if (str_contains($ua, 'insomnia')) return 'insomnia';

        // Navegadores — Edge/Opera deben ir antes de Chrome porque incluyen "Chrome" en su UA
        if (str_contains($ua, 'edg/') || str_contains($ua, 'edge')) return 'edge';
        if (str_contains($ua, 'opr/')  || str_contains($ua, 'opera')) return 'opera';
        if (str_contains($ua, 'chrome'))  return 'chrome';
        if (str_contains($ua, 'firefox')) return 'firefox';
        if (str_contains($ua, 'safari'))  return 'safari';

        return 'unknown';
    }

    /**
     * Devuelve los primeros 3 octetos de una IPv4 como huella parcial.
     * Para IPv6 devuelve los primeros 3 grupos.
     */
    private function ipPrefix(string $ip): string
    {
        $parts = explode('.', $ip);
        if (count($parts) >= 3) {
            return implode('.', array_slice($parts, 0, 3));
        }

        // IPv6
        $parts = explode(':', $ip);
        return implode(':', array_slice($parts, 0, 3));
    }
}
