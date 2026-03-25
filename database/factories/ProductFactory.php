<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->words(2, true);

        return [
            'name'           => ucfirst($name),
            'slug'           => Str::slug($name) . '-' . $this->faker->unique()->numberBetween(1, 9999),
            'canvas_title'   => ucfirst($name),
            'canvas_subtitle' => $this->faker->sentence(4),
            'body'           => $this->faker->paragraph(),
            'category_id'    => null,
            'is_active'      => true,
            'price'          => $this->faker->randomFloat(2, 9.99, 199.99),
            'docker_image'   => 'lava/test:latest',
            'image_path'     => null,
        ];
    }
}
