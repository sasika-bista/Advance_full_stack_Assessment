<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Goal>
 */
class GoalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'start_date' => null,
            'target_date' => null,
            'status' => fake()->randomElement([
                'not_started',
                'in_progress',
                'completed',
                'on_hold',
                'cancelled',
            ]),
        ];
    }
}
