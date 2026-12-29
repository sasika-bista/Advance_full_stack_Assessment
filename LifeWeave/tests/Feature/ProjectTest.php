<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_retrieve_their_own_projects(): void
    {
        $user = User::factory()->create();

        Project::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        Project::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/projects');

        $response->assertOk()
            ->assertJsonCount(3, 'projects');
    }

    public function test_user_can_create_a_project_without_a_goal(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/projects', [
                'title' => 'Build LifeWeave',
                'description' => 'Develop the personal management application.',
            ]);

        $response->assertCreated()
            ->assertJsonPath('project.title', 'Build LifeWeave')
            ->assertJsonPath('project.goal_id', null);

        $this->assertDatabaseHas('projects', [
            'user_id' => $user->id,
            'title' => 'Build LifeWeave',
        ]);
    }

    public function test_user_can_create_a_project_under_their_own_goal(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/projects', [
                'goal_id' => $goal->id,
                'title' => 'Complete Backend',
            ]);

        $response->assertCreated()
            ->assertJsonPath('project.goal_id', $goal->id);
    }

    public function test_user_cannot_assign_another_users_goal_to_a_project(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/projects', [
                'goal_id' => $goal->id,
                'title' => 'Invalid Project',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('goal_id');
    }

    public function test_user_can_retrieve_their_own_project(): void
    {
        $user = User::factory()->create();

        $project = Project::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/projects/{$project->id}");

        $response->assertOk()
            ->assertJsonPath('project.id', $project->id);
    }

    public function test_user_cannot_retrieve_another_users_project(): void
    {
        $user = User::factory()->create();

        $project = Project::factory()->create();

        $response = $this->actingAs($user)
            ->getJson("/api/projects/{$project->id}");

        $response->assertNotFound();
    }

    public function test_user_can_update_their_own_project(): void
    {
        $user = User::factory()->create();

        $project = Project::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/projects/{$project->id}", [
                'title' => 'Updated Project',
                'description' => 'Updated description.',
                'status' => 'in_progress',
            ]);

        $response->assertOk()
            ->assertJsonPath('project.title', 'Updated Project')
            ->assertJsonPath('project.status', 'in_progress');
    }

    public function test_user_cannot_update_another_users_project(): void
    {
        $user = User::factory()->create();

        $project = Project::factory()->create();

        $response = $this->actingAs($user)
            ->putJson("/api/projects/{$project->id}", [
                'title' => 'Unauthorized Update',
            ]);

        $response->assertNotFound();
    }

    public function test_user_can_change_a_projects_goal(): void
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
            ->putJson("/api/projects/{$project->id}", [
                'goal_id' => $secondGoal->id,
                'title' => $project->title,
            ]);

        $response->assertOk()
            ->assertJsonPath('project.goal_id', $secondGoal->id);
    }

    public function test_user_can_remove_a_project_from_its_goal(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $project = Project::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/projects/{$project->id}", [
                'goal_id' => null,
                'title' => $project->title,
            ]);

        $response->assertOk()
            ->assertJsonPath('project.goal_id', null);
    }

    public function test_user_cannot_assign_another_users_goal_during_update(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $project = Project::factory()->create([
            'user_id' => $user->id,
        ]);

        $goal = Goal::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/projects/{$project->id}", [
                'goal_id' => $goal->id,
                'title' => $project->title,
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('goal_id');
    }

    public function test_user_can_delete_their_own_project(): void
    {
        $user = User::factory()->create();

        $project = Project::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/projects/{$project->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_project(): void
    {
        $user = User::factory()->create();

        $project = Project::factory()->create();

        $response = $this->actingAs($user)
            ->deleteJson("/api/projects/{$project->id}");

        $response->assertNotFound();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_project_title_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/projects', [
                'description' => 'A project without a title.',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_invalid_project_status_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/projects', [
                'title' => 'Test Project',
                'status' => 'invalid_status',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_due_date_cannot_be_before_start_date(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/projects', [
                'title' => 'Test Project',
                'start_date' => '2026-12-20',
                'due_date' => '2026-12-10',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('due_date');
    }

    public function test_unauthenticated_user_cannot_access_projects(): void
    {
        $response = $this->getJson('/api/projects');

        $response->assertUnauthorized();
    }
}
