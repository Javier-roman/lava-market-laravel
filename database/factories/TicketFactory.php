<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'    => User::factory(),
            'subject'    => $this->faker->sentence(4),
            'priority'   => $this->faker->randomElement(['low', 'medium', 'high', 'critical']),
            'status'     => 'open',
            'ticket_ref' => 'LAVA-' . strtoupper($this->faker->unique()->lexify('??????')),
        ];
    }

    public function resolved(): static
    {
        return $this->state([
            'status'      => 'resolved',
            'resolved_at' => now(),
        ]);
    }
}
