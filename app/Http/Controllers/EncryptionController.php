<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class EncryptionController extends Controller
{
    public function encryptData(Request $request)
    {
        // Recibimos el "ruido" generado por el ratón
        $mouseData = $request->input('entropy_seed');
        
        // Creamos una clave hash única basada en tu movimiento
        $key = hash('sha256', $mouseData . config('app.key'));
        
        $mensajeOriginal = "ACCESO_CONCEDIDO_NUCLEO_LAVA";
        
        // Cifrado manual usando la semilla de movimiento
        $cipher = "AES-256-CBC";
        $iv = substr($key, 0, 16);
        $encrypted = openssl_encrypt($mensajeOriginal, $cipher, $key, 0, $iv);

        return response()->json([
            'status' => 'CYPHER_COMPLETE',
            'raw_seed' => substr($mouseData, 0, 20) . '...',
            'encrypted_msg' => $encrypted,
            'key_hash' => substr($key, 0, 10)
        ]);
    }
}