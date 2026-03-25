<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->randomElement(['Software', 'Gestion', 'Barberia', 'Almacen']);

        return [
            'parent_id'  => null,
            'name'       => $name,
            'slug'       => Str::slug($name) . '-' . $this->faker->unique()->numberBetween(1, 999),
            'sort_order' => 0,
        ];
    }
}
