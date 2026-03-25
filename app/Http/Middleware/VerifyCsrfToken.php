<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * URIs excluidas de la verificación CSRF.
     *
     * stripe/webhook debe estar aquí porque Stripe firma sus requests
     * con el header 'Stripe-Signature', no con un token CSRF de sesión.
     * La seguridad la garantiza StripeWebhookController::handle()
     * mediante Webhook::constructEvent() con verificación de firma HMAC.
     */
    protected $except = [
        'stripe/webhook',
    ];
}
