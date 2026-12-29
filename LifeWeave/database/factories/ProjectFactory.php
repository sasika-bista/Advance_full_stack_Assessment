<?php

namespace Database\Factories;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'goal_id' => null,
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'start_date' => fake()->optional()->date(),
            'due_date' => fake()->optional()->date(),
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
