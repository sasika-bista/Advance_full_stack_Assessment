<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MilestoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_retrieve_their_own_milestones(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create(['user_id' => $user->id]);

        Milestone::factory()->count(3)->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
            'project_id' => null,
        ]);

        Milestone::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/milestones');

        $response->assertOk()
            ->assertJsonCount(3, 'milestones');
    }

    public function test_user_can_create_milestone_under_their_goal(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/milestones', [
                'goal_id' => $goal->id,
                'title' => 'Complete database design',
            ]);

        $response->assertCreated()
            ->assertJsonPath('milestone.title', 'Complete database design')
            ->assertJsonPath('milestone.goal_id', $goal->id)
            ->assertJsonPath('milestone.project_id', null);

        $this->assertDatabaseHas('milestones', [
            'user_id' => $user->id,
            'goal_id' => $goal->id,
            'title' => 'Complete database design',
        ]);
    }

    public function test_user_can_create_milestone_under_their_project(): void
    {
        $user = User::factory()->create();

        $project = Project::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/milestones', [
                'project_id' => $project->id,
                'title' => 'Build authentication',
            ]);

        $response->assertCreated()
            ->assertJsonPath('milestone.project_id', $project->id)
            ->assertJsonPath('milestone.goal_id', null);
    }

    public function test_milestone_cannot_belong_to_both_goal_and_project(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)
            ->postJson('/api/milestones', [
                'goal_id' => $goal->id,
                'project_id' => $project->id,
                'title' => 'Invalid milestone',
            ]);

        $response->assertUnprocessable();
    }

    public function test_milestone_must_have_a_goal_or_project(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/milestones', [
                'title' => 'Milestone without parent',
            ]);

        $response->assertUnprocessable();
    }

    public function test_user_cannot_assign_another_users_goal(): void
    {
        $user = User::factory()->create();

        $anotherUser = User::factory()->create();

        $goal = Goal::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/milestones', [
                'goal_id' => $goal->id,
                'title' => 'Invalid milestone',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('goal_id');
    }

    public function test_user_cannot_assign_another_users_project(): void
    {
        $user = User::factory()->create();

        $project = Project::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/milestones', [
                'project_id' => $project->id,
                'title' => 'Invalid milestone',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('project_id');
    }

    public function test_user_can_retrieve_their_own_milestone(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create(['user_id' => $user->id]);

        $milestone = Milestone::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
            'project_id' => null,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/milestones/{$milestone->id}");

        $response->assertOk()
            ->assertJsonPath('milestone.id', $milestone->id);
    }

    public function test_user_cannot_retrieve_another_users_milestone(): void
    {
        $user = User::factory()->create();

        $milestone = Milestone::factory()->create();

        $response = $this->actingAs($user)
            ->getJson("/api/milestones/{$milestone->id}");

        $response->assertNotFound();
    }

    public function test_user_can_update_their_own_milestone(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create(['user_id' => $user->id]);

        $milestone = Milestone::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
            'project_id' => null,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/milestones/{$milestone->id}", [
                'goal_id' => $goal->id,
                'title' => 'Updated milestone',
                'status' => 'in_progress',
            ]);

        $response->assertOk()
            ->assertJsonPath('milestone.title', 'Updated milestone')
            ->assertJsonPath('milestone.status', 'in_progress');
    }

    public function test_user_can_update_milestone_without_changing_its_parent(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create(['user_id' => $user->id]);

        $milestone = Milestone::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
            'project_id' => null,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/milestones/{$milestone->id}", [
                'title' => 'Updated title only',
            ]);

        $response->assertOk()
            ->assertJsonPath('milestone.title', 'Updated title only')
            ->assertJsonPath('milestone.goal_id', $goal->id);
    }

    public function test_user_can_move_milestone_from_goal_to_project(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create(['user_id' => $user->id]);

        $project = Project::factory()->create(['user_id' => $user->id]);

        $milestone = Milestone::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
            'project_id' => null,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/milestones/{$milestone->id}", [
                'goal_id' => null,
                'project_id' => $project->id,
                'title' => $milestone->title,
            ]);

        $response->assertOk()
            ->assertJsonPath('milestone.goal_id', null)
            ->assertJsonPath('milestone.project_id', $project->id);
    }

    public function test_user_cannot_update_another_users_milestone(): void
    {
        $user = User::factory()->create();

        $milestone = Milestone::factory()->create();

        $response = $this->actingAs($user)
            ->putJson("/api/milestones/{$milestone->id}", [
                'title' => 'Unauthorized update',
            ]);

        $response->assertNotFound();
    }

    public function test_user_can_delete_their_own_milestone(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create(['user_id' => $user->id]);

        $milestone = Milestone::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
            'project_id' => null,
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/milestones/{$milestone->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('milestones', [
            'id' => $milestone->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_milestone(): void
    {
        $user = User::factory()->create();

        $milestone = Milestone::factory()->create();

        $response = $this->actingAs($user)
            ->deleteJson("/api/milestones/{$milestone->id}");

        $response->assertNotFound();

        $this->assertDatabaseHas('milestones', [
            'id' => $milestone->id,
        ]);
    }

    public function test_milestone_title_is_required(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)
            ->postJson('/api/milestones', [
                'goal_id' => $goal->id,
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_invalid_milestone_status_is_rejected(): void
    {
        $user = User::factory()->create();

        $goal = Goal::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)
            ->postJson('/api/milestones', [
                'goal_id' => $goal->id,
                'title' => 'Test milestone',
                'status' => 'invalid_status',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_unauthenticated_user_cannot_access_milestones(): void
    {
        $response = $this->getJson('/api/milestones');

        $response->assertUnauthorized();
    }
}
