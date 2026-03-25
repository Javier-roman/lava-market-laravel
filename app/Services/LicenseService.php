<?php

namespace App\Services;

use App\Models\License;
use App\Models\OrderItem;
use Illuminate\Support\Str;

/**
 * LAVA_LICENSE_SERVICE
 *
 * Genera y gestiona las claves de licencia únicas vinculadas a OrderItems.
 * Formato: LAVA-XXXX-XXXX-XXXX (letras mayúsculas + números)
 */
class LicenseService
{
    /**
     * Genera una clave de licencia y crea el registro License para un OrderItem.
     */
    public function generateForOrderItem(OrderItem $item): License
    {
        $item->loadMissing('order');

        $key = $this->generateUniqueKey();

        return License::create([
            'order_item_id' => $item->id,
            'user_id'       => $item->order->user_id,
            'product_id'    => $item->product_id,
            'license_key'   => $key,
            'status'        => 'active',
            'activated_at'  => now(),
        ]);
    }

    /**
     * Valida una clave de licencia (alias para el endpoint HTTP).
     */
    public function validateKey(string $key): array
    {
        return $this->validate($key);
    }

    /**
     * Valida si una clave de licencia existe y está activa.
     */
    public function validate(string $key): array
    {
        $license = License::where('license_key', $key)
            ->where('status', 'active')
            ->with(['user', 'product'])
            ->first();

        if (! $license) {
            return ['valid' => false, 'reason' => 'LICENSE_NOT_FOUND'];
        }

        return [
            'valid'     => true,
            'product'   => $license->product->name,
            'user'      => $license->user->email,
            'activated' => $license->activated_at->toDateString(),
        ];
    }

    private function generateUniqueKey(): string
    {
        do {
            $key = 'LAVA-' . $this->segment() . '-' . $this->segment() . '-' . $this->segment();
        } while (License::where('license_key', $key)->exists());

        return $key;
    }

    private function segment(): string
    {
        return strtoupper(Str::random(4));
    }
}
