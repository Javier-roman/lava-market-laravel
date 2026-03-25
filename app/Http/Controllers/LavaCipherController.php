<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LavaCipherController extends Controller
{
    public function encrypt(Request $request)
    {
        // Validamos que llegue la semilla de movimiento
        $movementData = $request->input('movement_seed');
        
        if (!$movementData) {
            return response()->json(['error' => 'No entropy detected'], 400);
        }

        // Generamos la llave maestra uniendo tu movimiento con la APP_KEY de Laravel
        $key = hash('sha256', $movementData . config('app.key'));
        $iv = substr(hash('sha256', $key), 0, 16); // Vector de inicialización
        
        $message = "ACCESO_CONCEDIDO_NUCLEO_LAVA_CORE";
        
        // Cifrado AES-256-CBC
        $encrypted = openssl_encrypt($message, 'AES-256-CBC', $key, 0, $iv);

        return response()->json([
            'status' => 'SUCCESS',
            'cypher' => $encrypted,
            'key_thumbprint' => substr($key, 0, 8)
        ]);
    }
}