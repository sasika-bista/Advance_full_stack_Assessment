<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    private function createTask(User $user, ?string $dueDate = '2026-12-30'): Task
    {
        return $user->tasks()->create([
            'title' => 'Test task',
            'due_date' => $dueDate,
            'status' => 'pending',
        ]);
    }

    private function createUserLocation(User $user): UserLocation
    {
        $location = Location::create([
            'name' => 'Home',
            'address' => 'Kathmandu, Nepal',
            'latitude' => 27.7172,
            'longitude' => 85.3240,
        ]);

        return $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'My Home',
        ]);
    }

    public function test_user_can_retrieve_their_own_reminders(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $task = $this->createTask($user);

        $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/reminders');

        $response->assertOk()
            ->assertJsonCount(1, 'reminders');
    }

    public function test_user_cannot_retrieve_another_users_reminders(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $task = $this->createTask($otherUser);

        $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/reminders');

        $response->assertOk()
            ->assertJsonCount(0, 'reminders');
    }

    public function test_user_can_create_an_exact_time_reminder(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $task = $this->createTask($user);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('reminders', [
            'task_id' => $task->id,
            'type' => 'time',
            'trigger_mode' => 'exact',
            'is_active' => true,
        ]);
    }

    public function test_user_can_create_a_relative_time_reminder(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $task = $this->createTask($user);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'time',
            'trigger_mode' => 'relative',
            'offset_minutes' => 30,
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('reminders', [
            'task_id' => $task->id,
            'type' => 'time',
            'trigger_mode' => 'relative',
            'offset_minutes' => 30,
        ]);
    }

    public function test_user_can_create_a_location_reminder(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $task = $this->createTask($user);
        $userLocation = $this->createUserLocation($user);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'location',
            'user_location_id' => $userLocation->id,
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('reminders', [
            'task_id' => $task->id,
            'type' => 'location',
            'user_location_id' => $userLocation->id,
            'is_active' => true,
        ]);
    }

    public function test_user_cannot_create_reminder_for_another_users_task(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $task = $this->createTask($otherUser);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('task_id');
    }

    public function test_user_cannot_create_location_reminder_using_another_users_location(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $task = $this->createTask($user);
        $userLocation = $this->createUserLocation($otherUser);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'location',
            'user_location_id' => $userLocation->id,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('user_location_id');
    }

    public function test_time_reminder_requires_task_due_date(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $task = $this->createTask($user, null);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('task_id');
    }

    public function test_time_reminder_requires_a_valid_trigger_mode(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $task = $this->createTask($user);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'time',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('trigger_mode');
    }

    public function test_exact_time_reminder_requires_trigger_at(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $task = $this->createTask($user);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'time',
            'trigger_mode' => 'exact',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('trigger_at');
    }

    public function test_relative_time_reminder_requires_offset_minutes(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $task = $this->createTask($user);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'time',
            'trigger_mode' => 'relative',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('offset_minutes');
    }

    public function test_location_reminder_requires_saved_location(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $task = $this->createTask($user);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'location',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('user_location_id');
    }

    public function test_location_reminder_cannot_have_time_settings(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $task = $this->createTask($user);
        $userLocation = $this->createUserLocation($user);

        $response = $this->postJson('/api/reminders', [
            'task_id' => $task->id,
            'type' => 'location',
            'user_location_id' => $userLocation->id,
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
        ]);

        $response->assertUnprocessable();
    }

    public function test_user_can_view_their_own_reminder(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user);

        $reminder = $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/reminders/{$reminder->id}");

        $response->assertOk()
            ->assertJsonPath('reminder.id', $reminder->id);
    }

    public function test_user_cannot_view_another_users_reminder(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $task = $this->createTask($otherUser);

        $reminder = $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/reminders/{$reminder->id}");

        $response->assertNotFound();
    }

    public function test_user_can_deactivate_their_own_reminder(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user);

        $reminder = $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson("/api/reminders/{$reminder->id}", [
            'is_active' => false,
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('reminders', [
            'id' => $reminder->id,
            'is_active' => false,
        ]);
    }

    public function test_user_cannot_update_another_users_reminder(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $task = $this->createTask($otherUser);

        $reminder = $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson("/api/reminders/{$reminder->id}", [
            'is_active' => false,
        ]);

        $response->assertNotFound();
    }

    public function test_user_can_delete_their_own_reminder(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user);

        $reminder = $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->deleteJson("/api/reminders/{$reminder->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('reminders', [
            'id' => $reminder->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_reminder(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $task = $this->createTask($otherUser);

        $reminder = $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2026-12-30 08:00:00',
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->deleteJson("/api/reminders/{$reminder->id}");

        $response->assertNotFound();

        $this->assertDatabaseHas('reminders', [
            'id' => $reminder->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_reminders(): void
    {
        $response = $this->getJson('/api/reminders');

        $response->assertUnauthorized();
    }
}
