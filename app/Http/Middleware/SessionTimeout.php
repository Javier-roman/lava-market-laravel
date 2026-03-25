<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * LAVA_SESSION_TIMEOUT
 *
 * Cierra la sesión automáticamente tras 30 minutos de inactividad.
 * El timeout se renueva con cada request autenticado.
 *
 * Protege contra: sesiones abiertas en ordenadores compartidos,
 * tokens de sesión robados con ventana de uso larga.
 */
class SessionTimeout
{
    protected int $timeoutMinutes = 30;

    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $lastActivity = Session::get('_last_activity_at');

            if ($lastActivity && (time() - $lastActivity) > ($this->timeoutMinutes * 60)) {
                Auth::logout();
                Session::invalidate();
                Session::regenerateToken();

                return redirect()->route('login')
                    ->with('status', 'SESSION_EXPIRED: Reconéctate para continuar.');
            }

            // Actualizar timestamp de última actividad
            Session::put('_last_activity_at', time());
        }

        return $next($request);
    }
}
