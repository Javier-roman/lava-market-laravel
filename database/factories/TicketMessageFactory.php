<?php

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TicketMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_id'     => Ticket::factory(),
            'author_id'     => User::factory(),
            'is_staff_reply' => false,
            'body'          => $this->faker->paragraph(),
        ];
    }
}
