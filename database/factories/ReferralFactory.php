<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ReferralFactory extends Factory
{
    public function definition(): array
    {
        return [
            'referrer_id'        => User::factory(),
            'referred_id'        => User::factory(),
            'entropy_pool_id'    => null,
            'referral_code_used' => strtoupper(Str::random(8)),
            'registered_at'      => now(),
        ];
    }
}
