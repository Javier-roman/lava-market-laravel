<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * LAVA_SECURITY_HEADERS
 *
 * Añade cabeceras HTTP de seguridad a todas las respuestas.
 * Protege contra: XSS, Clickjacking, MIME sniffing, información de referrer.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        // Eliminar el header que emite PHP/PHP-FPM antes de que llegue al cliente.
        // $response->header() sólo actúa sobre el objeto Symfony Response;
        // header_remove() suprime el que PHP añade a nivel de SAPI.
        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }

        $response = $next($request);

        // Evita que la página sea embebida en iframes (Clickjacking)
        $response->header('X-Frame-Options', 'SAMEORIGIN');

        // Impide que el navegador "adivine" el tipo de contenido
        $response->header('X-Content-Type-Options', 'nosniff');

        // Activa el filtro XSS del navegador (legacy, aún útil)
        $response->header('X-XSS-Protection', '1; mode=block');

        // No enviar el referrer completo a sitios externos
        $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Controla qué APIs del navegador puede usar la página
        $response->header('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Content Security Policy — permite Stripe, Google Fonts y CDNs necesarios
        // En local es permisivo con 'unsafe-inline' para Tailwind CDN
        // En producción, compilar Tailwind y quitar 'unsafe-inline'
        $response->header('Content-Security-Policy',
            "default-src 'self'; " .
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' " .
                "https://js.stripe.com " .
                "https://cdn.tailwindcss.com " .
                "https://cdn.jsdelivr.net " .
                "https://cdnjs.cloudflare.com; " .
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
            "font-src 'self' https://fonts.gstatic.com; " .
            "frame-src https://js.stripe.com https://hooks.stripe.com; " .
            "connect-src 'self' https://api.stripe.com; " .
            "img-src 'self' data:; "
        );

        // Quitar cabecera que revela que usamos PHP/Laravel.
        // La llamada a header_remove() al inicio del método elimina el nivel SAPI;
        // esto elimina el header también del objeto Response de Symfony.
        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
