<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Goal;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_retrieve_their_own_tasks(): void
    {
        $user = User::factory()->create();

        Task::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        Task::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/tasks');

        $response->assertOk()
            ->assertJsonCount(3, 'tasks');
    }

    public function test_user_can_create_an_independent_task(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'title' => 'Read Laravel documentation',
                'priority' => 'medium',
            ]);

        $response->assertCreated()
            ->assertJsonPath('task.title', 'Read Laravel documentation')
            ->assertJsonPath('task.category_id', null)
            ->assertJsonPath('task.goal_id', null)
            ->assertJsonPath('task.project_id', null)
            ->assertJsonPath('task.milestone_id', null);

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Read Laravel documentation',
        ]);
    }

    public function test_user_can_create_task_with_their_category(): void
    {
        $user = User::factory()->create();

        $category = Category::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'category_id' => $category->id,
                'title' => 'Complete assignment',
            ]);

        $response->assertCreated()
            ->assertJsonPath('task.category_id', $category->id);
    }

    public function test_user_cannot_assign_another_users_category(): void
    {
        $user = User::factory()->create();

        $category = Category::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'category_id' => $category->id,
                'title' => 'Invalid task',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_user_can_create_task_under_their_goal(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'goal_id' => $goal->id,
                'title' => 'Work towards goal',
            ]);

        $response->assertCreated()
            ->assertJsonPath('task.goal_id', $goal->id);
    }

    public function test_user_can_create_task_under_their_project(): void
    {
        $user = User::factory()->create();

        $project = Project::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'project_id' => $project->id,
                'title' => 'Complete project work',
            ]);

        $response->assertCreated()
            ->assertJsonPath('task.project_id', $project->id);
    }

    public function test_user_can_create_task_under_their_milestone(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $milestone = Milestone::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
            'project_id' => null,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'goal_id' => $goal->id,
                'milestone_id' => $milestone->id,
                'title' => 'Complete milestone work',
            ]);

        $response->assertCreated()
            ->assertJsonPath('task.milestone_id', $milestone->id);
    }

    public function test_user_cannot_assign_another_users_goal(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'goal_id' => $goal->id,
                'title' => 'Invalid task',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('goal_id');
    }

    public function test_user_cannot_assign_another_users_project(): void
    {
        $user = User::factory()->create();

        $project = Project::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'project_id' => $project->id,
                'title' => 'Invalid task',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('project_id');
    }

    public function test_user_cannot_assign_another_users_milestone(): void
    {
        $user = User::factory()->create();

        $milestone = Milestone::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'milestone_id' => $milestone->id,
                'title' => 'Invalid task',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('milestone_id');
    }

    public function test_task_cannot_have_inconsistent_goal_and_project(): void
    {
        $user = User::factory()->create();

        $firstGoal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $secondGoal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $project = Project::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $firstGoal->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'goal_id' => $secondGoal->id,
                'project_id' => $project->id,
                'title' => 'Inconsistent task',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('project_id');
    }

    public function test_task_must_match_its_milestone_relationship(): void
    {
        $user = User::factory()->create();

        $firstGoal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $secondGoal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $milestone = Milestone::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $firstGoal->id,
            'project_id' => null,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'goal_id' => $secondGoal->id,
                'milestone_id' => $milestone->id,
                'title' => 'Inconsistent milestone task',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('goal_id');
    }

    public function test_user_can_retrieve_their_own_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/tasks/{$task->id}");

        $response->assertOk()
            ->assertJsonPath('task.id', $task->id);
    }

    public function test_user_cannot_retrieve_another_users_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->create();

        $response = $this->actingAs($user)
            ->getJson("/api/tasks/{$task->id}");

        $response->assertNotFound();
    }

    public function test_user_can_update_their_own_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/tasks/{$task->id}", [
                'title' => 'Updated task',
                'status' => 'in_progress',
                'priority' => 'high',
            ]);

        $response->assertOk()
            ->assertJsonPath('task.title', 'Updated task')
            ->assertJsonPath('task.status', 'in_progress')
            ->assertJsonPath('task.priority', 'high');
    }

    public function test_user_cannot_update_another_users_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->create();

        $response = $this->actingAs($user)
            ->putJson("/api/tasks/{$task->id}", [
                'title' => 'Unauthorized update',
            ]);

        $response->assertNotFound();
    }

    public function test_user_can_delete_their_own_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/tasks/{$task->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->create();

        $response = $this->actingAs($user)
            ->deleteJson("/api/tasks/{$task->id}");

        $response->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_task_title_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'description' => 'Task without a title.',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_invalid_task_priority_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'title' => 'Test task',
                'priority' => 'extreme',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('priority');
    }

    public function test_invalid_task_status_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'title' => 'Test task',
                'status' => 'invalid_status',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_due_date_cannot_be_before_start_date(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/tasks', [
                'title' => 'Test task',
                'start_date' => '2026-12-20',
                'due_date' => '2026-12-10',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('due_date');
    }

    public function test_unauthenticated_user_cannot_access_tasks(): void
    {
        $response = $this->getJson('/api/tasks');

        $response->assertUnauthorized();
    }
}
