<?php

namespace Database\Factories;

use App\Models\Goal;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Milestone>
 */
class MilestoneFactory extends Factory
{
    public function definition(): array
    {
        $belongsToGoal = fake()->boolean();

        return [
            'user_id' => User::factory(),
            'goal_id' => $belongsToGoal ? Goal::factory() : null,
            'project_id' => $belongsToGoal ? null : Project::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'due_date' => fake()->optional()->date(),
            'status' => fake()->randomElement([
                'not_started',
                'in_progress',
                'completed',
            ]),
        ];
    }
}
