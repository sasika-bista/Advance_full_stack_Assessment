<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('now', '+30 days');

        return [
            'user_id' => User::factory(),
            'user_location_id' => null,
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'start_at' => $start,
            'end_at' => (clone $start)->modify('+1 hour'),
            'recurrence_frequency' => null,
            'recurrence_interval' => 1,
            'recurrence_days' => null,
            'recurrence_until' => null,
        ];
    }
}
