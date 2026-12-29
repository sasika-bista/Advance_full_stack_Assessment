<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_retrieve_their_own_goals(): void
    {
        $user = User::factory()->create();

        Goal::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        Goal::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/goals')
            ->assertOk()
            ->assertJsonCount(3, 'goals');
    }

    public function test_user_can_create_a_goal(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/goals', [
                'title' => 'Complete my degree',
                'description' => 'Finish my university studies.',
                'start_date' => '2026-01-01',
                'target_date' => '2027-12-31',
                'status' => 'in_progress',
            ])
            ->assertCreated()
            ->assertJsonPath('goal.title', 'Complete my degree');

        $this->assertDatabaseHas('goals', [
            'user_id' => $user->id,
            'title' => 'Complete my degree',
        ]);
    }

    public function test_user_can_retrieve_their_own_goal(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->getJson("/api/goals/{$goal->id}")
            ->assertOk()
            ->assertJsonPath('goal.id', $goal->id);
    }

    public function test_user_cannot_retrieve_another_users_goal(): void
    {
        $user = User::factory()->create();
        $otherGoal = Goal::factory()->create();

        $this->actingAs($user)
            ->getJson("/api/goals/{$otherGoal->id}")
            ->assertNotFound();
    }

    public function test_user_can_update_their_own_goal(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->putJson("/api/goals/{$goal->id}", [
                'title' => 'Updated goal',
                'description' => 'Updated description.',
                'status' => 'completed',
            ])
            ->assertOk()
            ->assertJsonPath('goal.title', 'Updated goal');

        $this->assertDatabaseHas('goals', [
            'id' => $goal->id,
            'title' => 'Updated goal',
            'status' => 'completed',
        ]);
    }

    public function test_user_cannot_update_another_users_goal(): void
    {
        $user = User::factory()->create();

        $otherGoal = Goal::factory()->create([
            'title' => 'Original goal',
        ]);

        $this->actingAs($user)
            ->putJson("/api/goals/{$otherGoal->id}", [
                'title' => 'Attempted update',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('goals', [
            'id' => $otherGoal->id,
            'title' => 'Original goal',
        ]);
    }

    public function test_user_can_delete_their_own_goal(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/goals/{$goal->id}")
            ->assertOk();

        $this->assertDatabaseMissing('goals', [
            'id' => $goal->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_goal(): void
    {
        $user = User::factory()->create();

        $otherGoal = Goal::factory()->create();

        $this->actingAs($user)
            ->deleteJson("/api/goals/{$otherGoal->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('goals', [
            'id' => $otherGoal->id,
        ]);
    }

    public function test_goal_title_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/goals', [
                'description' => 'A goal without a title.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_goal_rejects_an_invalid_status(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/goals', [
                'title' => 'Invalid status goal',
                'status' => 'unknown',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_target_date_cannot_be_before_start_date(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/goals', [
                'title' => 'Invalid date goal',
                'start_date' => '2026-12-20',
                'target_date' => '2026-12-10',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('target_date');
    }

    public function test_different_users_can_have_goals_with_the_same_title(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $this->actingAs($firstUser)
            ->postJson('/api/goals', [
                'title' => 'Learn programming',
            ])
            ->assertCreated();

        $this->actingAs($secondUser)
            ->postJson('/api/goals', [
                'title' => 'Learn programming',
            ])
            ->assertCreated();

        $this->assertDatabaseCount('goals', 2);
    }

    public function test_unauthenticated_user_cannot_access_goals(): void
    {
        $this->getJson('/api/goals')->assertUnauthorized();

        $this->postJson('/api/goals', [
            'title' => 'Unauthorized goal',
        ])->assertUnauthorized();
    }

    public function test_user_can_create_a_goal_without_optional_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/goals', [
                'title' => 'Simple goal',
            ])
            ->assertCreated()
            ->assertJsonPath('goal.title', 'Simple goal')
            ->assertJsonPath('goal.status', 'not_started');

        $this->assertDatabaseHas('goals', [
            'user_id' => $user->id,
            'title' => 'Simple goal',
            'status' => 'not_started',
        ]);
    }

    public function test_goal_response_includes_associated_record_counts(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        Project::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
        ]);

        Milestone::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
            'project_id' => null,
        ]);

        Task::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
        ]);

        $this->actingAs($user)
            ->getJson("/api/goals/{$goal->id}")
            ->assertOk()
            ->assertJsonPath('goal.projects_count', 1)
            ->assertJsonPath('goal.milestones_count', 1)
            ->assertJsonPath('goal.tasks_count', 1);
    }
}
