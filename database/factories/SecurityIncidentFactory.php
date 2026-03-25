<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SecurityIncidentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'       => null,
            'incident_type' => $this->faker->randomElement([
                'injection_attempt',
                'brute_force',
                'bot_detected',
            ]),
            'severity'    => $this->faker->randomElement(['low', 'medium', 'high', 'critical']),
            'ip_address'  => $this->faker->ipv4(),
            'payload'     => null,
            'resolved_at' => null,
        ];
    }
}
