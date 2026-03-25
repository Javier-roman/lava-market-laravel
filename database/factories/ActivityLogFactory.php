<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ActivityLogFactory extends Factory
{
    protected $model = ActivityLog::class;

    public function definition(): array
    {
        return [
            'user_id'     => null,
            'event'       => $this->faker->randomElement([
                'login', 'login_failed', 'register', 'logout',
                'password_changed', 'order_completed',
            ]),
            'description' => $this->faker->sentence(),
            'ip_address'  => $this->faker->ipv4(),
            'user_agent'  => $this->faker->userAgent(),
        ];
    }

    public function forUser(User $user): self
    {
        return $this->state(['user_id' => $user->id]);
    }

    public function event(string $event): self
    {
        return $this->state(['event' => $event]);
    }
}
