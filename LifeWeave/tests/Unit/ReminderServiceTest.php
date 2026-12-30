<?php

namespace Tests\Unit;

use App\Models\Location;
use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use App\Models\UserLocation;
use App\Services\ReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReminderServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReminderService $reminderService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reminderService = new ReminderService();
    }

    private function createTask(
        User $user,
        ?string $dueDate = '2027-01-15'
    ): Task {
        return $user->tasks()->create([
            'title' => 'Complete assignment',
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

    public function test_it_creates_an_exact_time_reminder(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user);

        $reminder = $this->reminderService->createReminder($task, [
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2027-01-14 08:00:00',
        ]);

        $this->assertDatabaseHas('reminders', [
            'id' => $reminder->id,
            'task_id' => $task->id,
            'type' => 'time',
            'trigger_mode' => 'exact',
            'is_active' => true,
        ]);
    }

    public function test_it_creates_a_relative_time_reminder(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user);

        $reminder = $this->reminderService->createReminder($task, [
            'type' => 'time',
            'trigger_mode' => 'relative',
            'offset_minutes' => 30,
        ]);

        $this->assertDatabaseHas('reminders', [
            'id' => $reminder->id,
            'task_id' => $task->id,
            'type' => 'time',
            'trigger_mode' => 'relative',
            'offset_minutes' => 30,
        ]);
    }

    public function test_it_creates_a_location_reminder(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user);

        $userLocation = $this->createUserLocation($user);

        $reminder = $this->reminderService->createReminder($task, [
            'type' => 'location',
            'user_location_id' => $userLocation->id,
        ]);

        $this->assertDatabaseHas('reminders', [
            'id' => $reminder->id,
            'task_id' => $task->id,
            'type' => 'location',
            'user_location_id' => $userLocation->id,
            'is_active' => true,
        ]);
    }

    public function test_it_cannot_create_a_time_reminder_without_task_due_date(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user, null);

        $this->expectException(ValidationException::class);

        $this->reminderService->createReminder($task, [
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2027-01-14 08:00:00',
        ]);
    }

    public function test_it_defaults_new_reminders_to_active(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user);

        $reminder = $this->reminderService->createReminder($task, [
            'type' => 'time',
            'trigger_mode' => 'relative',
            'offset_minutes' => 30,
        ]);

        $this->assertTrue($reminder->is_active);
    }

    public function test_it_can_deactivate_a_reminder(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user);

        $reminder = $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2027-01-14 08:00:00',
            'is_active' => true,
        ]);

        $updatedReminder = $this->reminderService->updateReminder(
            $reminder,
            ['is_active' => false]
        );

        $this->assertFalse($updatedReminder->is_active);

        $this->assertDatabaseHas('reminders', [
            'id' => $reminder->id,
            'is_active' => false,
        ]);
    }

    public function test_it_can_activate_an_inactive_reminder(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user);

        $reminder = $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2027-01-14 08:00:00',
            'is_active' => false,
        ]);

        $updatedReminder = $this->reminderService->updateReminder(
            $reminder,
            ['is_active' => true]
        );

        $this->assertTrue($updatedReminder->is_active);
    }

    public function test_it_can_delete_a_reminder(): void
    {
        $user = User::factory()->create();
        $task = $this->createTask($user);

        $reminder = $task->reminders()->create([
            'type' => 'time',
            'trigger_mode' => 'exact',
            'trigger_at' => '2027-01-14 08:00:00',
            'is_active' => true,
        ]);

        $result = $this->reminderService->deleteReminder($reminder);

        $this->assertTrue($result);

        $this->assertDatabaseMissing('reminders', [
            'id' => $reminder->id,
        ]);
    }
}
