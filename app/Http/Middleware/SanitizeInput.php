<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * LAVA_SANITIZE_INPUT
 *
 * Limpia los inputs de texto de caracteres peligrosos para XSS.
 * Se aplica a campos que se muestran en HTML sin escapado adicional.
 * NO se aplica a campos de contraseña ni datos binarios.
 *
 * Campos excluidos de sanitización (datos legítimos):
 * - password, password_confirmation, current_password
 * - _token, _method
 * - stripe_* (datos de pago)
 */
class SanitizeInput
{
    protected array $except = [
        'password',
        'password_confirmation',
        'current_password',
        '_token',
        '_method',
        'movement_seed',
    ];

    public function handle(Request $request, Closure $next)
    {
        $input = $request->except($this->except);
        $clean = $this->sanitize($input);

        // Re-merge preservando los campos excluidos
        $request->merge($clean);

        return $next($request);
    }

    private function sanitize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->sanitize($value);
            } elseif (is_string($value)) {
                // htmlspecialchars convierte < > " ' & en entidades HTML
                // ENT_QUOTES cubre tanto " como '
                $data[$key] = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8', false);
            }
        }
        return $data;
    }
}
