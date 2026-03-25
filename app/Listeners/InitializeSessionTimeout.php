<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Session;

/**
 * LAVA_SESSION_TIMEOUT_INIT
 *
 * Inicializa el timestamp de actividad en el momento exacto del login.
 * Sin esto, el reloj de inactividad no arranca hasta el primer request
 * posterior al login, dejando una ventana de uso indefinido para sesiones robadas.
 */
class InitializeSessionTimeout
{
    public function handle(Login $event): void
    {
        Session::put('_last_activity_at', time());
    }
}
