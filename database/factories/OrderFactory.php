<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        $total = $this->faker->randomFloat(2, 9.99, 199.99);

        return [
            'user_id'  => User::factory(),
            'status'   => 'completed',
            'currency' => 'EUR',
            'subtotal' => $total,
            'total'    => $total,
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending']);
    }

    public function completed(): static
    {
        return $this->state(['status' => 'completed']);
    }

    public function failed(): static
    {
        return $this->state(['status' => 'failed']);
    }
}
