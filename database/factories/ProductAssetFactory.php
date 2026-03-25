<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductAssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id'    => Product::factory(),
            'version_label' => 'v1.0.0',
            'docker_image'  => 'lava/test:latest',
            'checksum'      => hash('sha256', $this->faker->unique()->uuid()),
            'is_current'    => true,
            'released_at'   => now(),
        ];
    }
}
