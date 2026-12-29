<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Habit>
 */
class HabitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'frequency_days' => ['monday', 'wednesday', 'friday'],
            'start_date' => now()->toDateString(),
            'end_date' => null,
            'status' => 'active',
        ];
    }
}
