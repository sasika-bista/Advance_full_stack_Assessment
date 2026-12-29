<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitTest extends TestCase
{
    use RefreshDatabase;

    private function validHabitData(): array
    {
        return [
            'title' => 'Read books',
            'description' => 'Read for 30 minutes every day.',
            'frequency_days' => ['monday', 'wednesday', 'friday'],
            'start_date' => '2026-12-29',
            'end_date' => null,
            'status' => 'active',
        ];
    }

    public function test_user_can_retrieve_their_own_habits(): void
    {
        $user = User::factory()->create();

        Habit::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/habits');

        $response->assertOk()
            ->assertJsonCount(3, 'habits');
    }

    public function test_user_cannot_retrieve_another_users_habits(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        Habit::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/habits');

        $response->assertOk()
            ->assertJsonCount(0, 'habits');
    }

    public function test_user_can_create_a_habit(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/habits', $this->validHabitData());

        $response->assertCreated()
            ->assertJsonPath('habit.title', 'Read books');

        $this->assertDatabaseHas('habits', [
            'user_id' => $user->id,
            'title' => 'Read books',
        ]);
    }

    public function test_habit_is_created_under_authenticated_user(): void
    {
        $user = User::factory()->create();

        $data = $this->validHabitData();
        $data['user_id'] = User::factory()->create()->id;

        $this->actingAs($user)
            ->postJson('/api/habits', $data)
            ->assertCreated();

        $this->assertDatabaseHas('habits', [
            'user_id' => $user->id,
            'title' => 'Read books',
        ]);
    }

    public function test_user_can_retrieve_their_own_habit(): void
    {
        $user = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/habits/{$habit->id}");

        $response->assertOk()
            ->assertJsonPath('habit.id', $habit->id);
    }

    public function test_user_cannot_retrieve_another_users_habit(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $this->actingAs($user)
            ->getJson("/api/habits/{$habit->id}")
            ->assertNotFound();
    }

    public function test_user_can_update_their_own_habit(): void
    {
        $user = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
        ]);

        $data = $this->validHabitData();
        $data['title'] = 'Updated reading habit';

        $this->actingAs($user)
            ->putJson("/api/habits/{$habit->id}", $data)
            ->assertOk()
            ->assertJsonPath('habit.title', 'Updated reading habit');

        $this->assertDatabaseHas('habits', [
            'id' => $habit->id,
            'title' => 'Updated reading habit',
        ]);
    }

    public function test_user_cannot_update_another_users_habit(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $this->actingAs($user)
            ->putJson("/api/habits/{$habit->id}", $this->validHabitData())
            ->assertNotFound();
    }

    public function test_user_can_archive_their_habit(): void
    {
        $user = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
            'status' => 'active',
        ]);

        $data = $this->validHabitData();
        $data['status'] = 'archived';

        $this->actingAs($user)
            ->putJson("/api/habits/{$habit->id}", $data)
            ->assertOk()
            ->assertJsonPath('habit.status', 'archived');
    }

    public function test_user_can_restore_an_archived_habit(): void
    {
        $user = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
            'status' => 'archived',
        ]);

        $data = $this->validHabitData();
        $data['status'] = 'active';

        $this->actingAs($user)
            ->putJson("/api/habits/{$habit->id}", $data)
            ->assertOk()
            ->assertJsonPath('habit.status', 'active');
    }

    public function test_user_can_delete_their_habit(): void
    {
        $user = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/habits/{$habit->id}")
            ->assertOk();

        $this->assertDatabaseMissing('habits', [
            'id' => $habit->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_habit(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/habits/{$habit->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('habits', [
            'id' => $habit->id,
        ]);
    }

    public function test_habit_title_is_required(): void
    {
        $user = User::factory()->create();

        $data = $this->validHabitData();
        unset($data['title']);

        $this->actingAs($user)
            ->postJson('/api/habits', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_frequency_days_is_required(): void
    {
        $user = User::factory()->create();

        $data = $this->validHabitData();
        unset($data['frequency_days']);

        $this->actingAs($user)
            ->postJson('/api/habits', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('frequency_days');
    }

    public function test_invalid_weekday_is_rejected(): void
    {
        $user = User::factory()->create();

        $data = $this->validHabitData();
        $data['frequency_days'] = ['monday', 'funday'];

        $this->actingAs($user)
            ->postJson('/api/habits', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('frequency_days.1');
    }

    public function test_duplicate_weekdays_are_rejected(): void
    {
        $user = User::factory()->create();

        $data = $this->validHabitData();
        $data['frequency_days'] = ['monday', 'monday'];

        $this->actingAs($user)
            ->postJson('/api/habits', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('frequency_days.1');
    }

    public function test_end_date_cannot_be_before_start_date(): void
    {
        $user = User::factory()->create();

        $data = $this->validHabitData();
        $data['start_date'] = '2026-12-30';
        $data['end_date'] = '2026-12-29';

        $this->actingAs($user)
            ->postJson('/api/habits', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');
    }

    public function test_invalid_habit_status_is_rejected(): void
    {
        $user = User::factory()->create();

        $data = $this->validHabitData();
        $data['status'] = 'paused';

        $this->actingAs($user)
            ->postJson('/api/habits', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_unauthenticated_user_cannot_access_habits(): void
    {
        $this->getJson('/api/habits')
            ->assertUnauthorized();
    }
}
