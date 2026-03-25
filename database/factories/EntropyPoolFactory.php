<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EntropyPoolFactory extends Factory
{
    public function definition(): array
    {
        return [
            'source_id'       => null,
            'sha256_checksum' => hash('sha256', $this->faker->unique()->uuid()),
            'frame_count'     => $this->faker->numberBetween(500, 5000),
            'byte_count'      => $this->faker->numberBetween(256, 4096),
            'shannon_entropy' => $this->faker->randomFloat(2, 6.5, 7.99),
            'variance_score'  => $this->faker->randomFloat(2, 0.5, 3.0),
            'quality_gates'   => json_encode([
                'shannon'     => true,
                'variance'    => true,
                'frame_count' => true,
            ]),
            'is_consumed'  => false,
            'collected_at' => now()->startOfMinute(),
            'ingested_at'  => now(),
            'consumed_at'  => null,
            'expires_at'   => now()->addDays(30),
        ];
    }
}
