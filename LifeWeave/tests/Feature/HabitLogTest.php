<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitLogTest extends TestCase
{
    use RefreshDatabase;

    private function createScheduledHabit(User $user): Habit
    {
        return Habit::factory()->create([
            'user_id' => $user->id,
            'frequency_days' => [
                strtolower(now()->format('l')),
            ],
            'start_date' => now()->toDateString(),
            'end_date' => null,
            'status' => 'active',
        ]);
    }

    public function test_user_can_retrieve_their_own_habit_logs(): void
    {
        $user = User::factory()->create();
        $habit = $this->createScheduledHabit($user);

        $habit->habitLogs()->create([
            'log_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/habit-logs');

        $response->assertOk()
            ->assertJsonCount(1, 'habit_logs')
            ->assertJsonFragment([
                'status' => 'completed',
            ]);
    }

    public function test_user_cannot_retrieve_another_users_habit_logs(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $habit = $this->createScheduledHabit($anotherUser);

        $habit->habitLogs()->create([
            'log_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/habit-logs');

        $response->assertOk()
            ->assertJsonCount(0, 'habit_logs');
    }

    public function test_user_can_create_a_completed_habit_log(): void
    {
        $user = User::factory()->create();
        $habit = $this->createScheduledHabit($user);

        $response = $this->actingAs($user)
            ->postJson('/api/habit-logs', [
                'habit_id' => $habit->id,
                'log_date' => now()->toDateString(),
                'status' => 'completed',
            ]);

        $response->assertCreated()
            ->assertJsonFragment([
                'status' => 'completed',
            ]);

        $this->assertDatabaseHas('habit_logs', [
            'habit_id' => $habit->id,
            'log_date' => now()->toDateString() . ' 00:00:00',
            'status' => 'completed',
        ]);
    }

    public function test_user_can_create_a_missed_habit_log(): void
    {
        $user = User::factory()->create();
        $habit = $this->createScheduledHabit($user);

        $response = $this->actingAs($user)
            ->postJson('/api/habit-logs', [
                'habit_id' => $habit->id,
                'log_date' => now()->toDateString(),
                'status' => 'missed',
            ]);

        $response->assertCreated()
            ->assertJsonFragment([
                'status' => 'missed',
            ]);
    }

    public function test_user_cannot_create_log_for_another_users_habit(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $habit = $this->createScheduledHabit($anotherUser);

        $response = $this->actingAs($user)
            ->postJson('/api/habit-logs', [
                'habit_id' => $habit->id,
                'log_date' => now()->toDateString(),
                'status' => 'completed',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('habit_id');
    }

    public function test_user_cannot_create_log_for_archived_habit(): void
    {
        $user = User::factory()->create();

        $habit = $this->createScheduledHabit($user);
        $habit->update(['status' => 'archived']);

        $response = $this->actingAs($user)
            ->postJson('/api/habit-logs', [
                'habit_id' => $habit->id,
                'log_date' => now()->toDateString(),
                'status' => 'completed',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('habit_id');
    }

    public function test_user_cannot_create_log_for_unscheduled_day(): void
    {
        $user = User::factory()->create();

        $today = now()->startOfDay();

        $differentDay = $today->copy()->addDay();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
            'frequency_days' => [
                strtolower($differentDay->format('l')),
            ],
            'start_date' => $today->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/habit-logs', [
                'habit_id' => $habit->id,
                'log_date' => $today->toDateString(),
                'status' => 'completed',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('log_date');
    }

    public function test_user_cannot_create_log_for_future_date(): void
    {
        $user = User::factory()->create();

        $today = now()->startOfDay();
        $tomorrow = $today->copy()->addDay();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
            'frequency_days' => [
                strtolower($tomorrow->format('l')),
            ],
            'start_date' => $today->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/habit-logs', [
                'habit_id' => $habit->id,
                'log_date' => $tomorrow->toDateString(),
                'status' => 'completed',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('log_date');
    }

    public function test_user_cannot_create_log_before_habit_start_date(): void
    {
        $user = User::factory()->create();

        $today = now()->startOfDay();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
            'frequency_days' => [
                strtolower($today->format('l')),
            ],
            'start_date' => $today->copy()->addDay()->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/habit-logs', [
                'habit_id' => $habit->id,
                'log_date' => $today->toDateString(),
                'status' => 'completed',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('log_date');
    }

    public function test_user_cannot_create_log_after_habit_end_date(): void
    {
        $user = User::factory()->create();

        $today = now()->startOfDay();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
            'frequency_days' => [
                strtolower($today->format('l')),
            ],
            'start_date' => $today->copy()->subDays(2)->toDateString(),
            'end_date' => $today->copy()->subDay()->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/habit-logs', [
                'habit_id' => $habit->id,
                'log_date' => $today->toDateString(),
                'status' => 'completed',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('log_date');
    }

    public function test_user_cannot_create_duplicate_log_for_same_habit_and_date(): void
    {
        $user = User::factory()->create();
        $habit = $this->createScheduledHabit($user);

        $habit->habitLogs()->create([
            'log_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/habit-logs', [
                'habit_id' => $habit->id,
                'log_date' => now()->toDateString(),
                'status' => 'missed',
            ]);

        $response->assertUnprocessable()
        ->assertJsonValidationErrors('log_date');
    }

    public function test_user_can_view_their_own_habit_log(): void
    {
        $user = User::factory()->create();
        $habit = $this->createScheduledHabit($user);

        $log = $habit->habitLogs()->create([
            'log_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/habit-logs/{$log->id}");

        $response->assertOk()
            ->assertJsonFragment([
                'status' => 'completed',
            ]);
    }

    public function test_user_cannot_view_another_users_habit_log(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $habit = $this->createScheduledHabit($anotherUser);

        $log = $habit->habitLogs()->create([
            'log_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/habit-logs/{$log->id}");

        $response->assertNotFound();
    }

    public function test_user_can_update_completed_log_to_missed(): void
    {
        $user = User::factory()->create();
        $habit = $this->createScheduledHabit($user);

        $log = $habit->habitLogs()->create([
            'log_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/habit-logs/{$log->id}", [
                'status' => 'missed',
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('habit_logs', [
            'id' => $log->id,
            'status' => 'missed',
        ]);
    }

    public function test_user_cannot_change_missed_log_to_completed(): void
    {
        $user = User::factory()->create();
        $habit = $this->createScheduledHabit($user);

        $log = $habit->habitLogs()->create([
            'log_date' => now()->toDateString(),
            'status' => 'missed',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/habit-logs/{$log->id}", [
                'status' => 'completed',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('habit_logs', [
            'id' => $log->id,
            'status' => 'missed',
        ]);
    }

    public function test_user_cannot_update_another_users_habit_log(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $habit = $this->createScheduledHabit($anotherUser);

        $log = $habit->habitLogs()->create([
            'log_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/habit-logs/{$log->id}", [
                'status' => 'missed',
            ]);

        $response->assertNotFound();
    }

    public function test_user_can_delete_their_own_habit_log(): void
    {
        $user = User::factory()->create();
        $habit = $this->createScheduledHabit($user);

        $log = $habit->habitLogs()->create([
            'log_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/habit-logs/{$log->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('habit_logs', [
            'id' => $log->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_habit_log(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $habit = $this->createScheduledHabit($anotherUser);

        $log = $habit->habitLogs()->create([
            'log_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/habit-logs/{$log->id}");

        $response->assertNotFound();
    }

    public function test_unauthenticated_user_cannot_access_habit_logs(): void
    {
        $response = $this->getJson('/api/habit-logs');

        $response->assertUnauthorized();
    }
}
