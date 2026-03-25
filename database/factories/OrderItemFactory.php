<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id'         => Order::factory(),
            'product_id'       => Product::factory(),
            'product_asset_id' => null,
            'unit_price'       => $this->faker->randomFloat(2, 9.99, 199.99),
            'quantity'         => 1,
        ];
    }
}
