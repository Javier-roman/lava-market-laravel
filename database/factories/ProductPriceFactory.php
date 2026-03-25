<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductPriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id'  => Product::factory(),
            'amount'      => $this->faker->randomFloat(2, 9.99, 199.99),
            'currency'    => 'EUR',
            'valid_from'  => now()->subMonth(),
            'valid_until' => null,
        ];
    }
}
