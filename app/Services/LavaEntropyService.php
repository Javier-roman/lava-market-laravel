<?php

namespace App\Services;

use App\Models\EntropyPool;
use App\Models\EntropyUsage;
use Illuminate\Support\Facades\DB;

class LavaEntropyService
{
    /**
     * Genera un hash HMAC-SHA256 mezclando entropía de la lámpara de lava
     * con CSPRNG. Si no hay pool disponible, usa solo CSPRNG (fallback).
     *
     * @param  string $context  Nombre de la tabla destino ('licenses', 'tickets', etc.)
     * @return string           Hash hex de 64 caracteres
     */
    public function generate(string $context): string
    {
        return DB::transaction(function () use ($context) {
            $pool = EntropyPool::where('is_consumed', false)
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
                })
                ->where('shannon_entropy', '>=', 6.5)
                ->where('frame_count', '>=', 100)
                ->orderBy('collected_at')
                ->lockForUpdate()
                ->first();

            if ($pool) {
                $lavaBytes  = hex2bin($pool->sha256_checksum);
                $csrngBytes = random_bytes(32);
                $seed       = $lavaBytes ^ $csrngBytes;
                $hash       = hash_hmac('sha256', $seed, config('app.key'));

                $pool->update([
                    'is_consumed' => true,
                    'consumed_at' => now(),
                ]);

                EntropyUsage::create([
                    'pool_id'       => $pool->id,
                    'target_table'  => $context,
                    'target_id'     => 0,
                    'algorithm'     => 'HMAC-SHA256-LAVA',
                    'fallback_used' => false,
                    'used_at'       => now(),
                ]);

                return $hash;
            }

            // Fallback: solo CSPRNG, sin lámpara
            $hash = hash_hmac('sha256', random_bytes(32), config('app.key'));

            EntropyUsage::create([
                'pool_id'       => null,
                'target_table'  => $context,
                'target_id'     => 0,
                'algorithm'     => 'HMAC-SHA256-CSPRNG',
                'fallback_used' => true,
                'used_at'       => now(),
            ]);

            return $hash;
        });
    }
}
