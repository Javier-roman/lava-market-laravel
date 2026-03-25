<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class LicenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_item_id'   => null,
            'user_id'         => User::factory(),
            'product_id'      => Product::factory(),
            'entropy_pool_id' => null,
            'license_key'     => 'LAVA-' . strtoupper(Str::random(4))
                                 . '-' . strtoupper(Str::random(4))
                                 . '-' . strtoupper(Str::random(4)),
            'status'       => 'active',
            'activated_at' => now(),
            'expires_at'   => null,
        ];
    }
}
