<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EntropySourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'        => $this->faker->unique()->randomElement(['lava_lamp', 'mouse_movement']),
            'description' => $this->faker->sentence(),
            'is_active'   => true,
        ];
    }
}
