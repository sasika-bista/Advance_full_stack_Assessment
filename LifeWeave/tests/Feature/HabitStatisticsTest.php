<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitStatisticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Use a fixed date so our statistics are predictable.
        $this->travelTo(now()->setDate(2026, 12, 31)->startOfDay());
    }

    public function test_user_can_retrieve_statistics_for_their_own_habit(): void
    {
        $user = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
            'start_date' => '2026-12-21',
            'end_date' => null,
            'frequency_days' => [
                'monday',
                'wednesday',
                'friday',
            ],
            'status' => 'active',
        ]);

        // Create completed and missed logs.
        $habit->habitLogs()->createMany([
            [
                'log_date' => '2026-12-21',
                'status' => 'completed',
            ],
            [
                'log_date' => '2026-12-23',
                'status' => 'completed',
            ],
            [
                'log_date' => '2026-12-25',
                'status' => 'missed',
            ],
            [
                'log_date' => '2026-12-28',
                'status' => 'completed',
            ],
            [
                'log_date' => '2026-12-30',
                'status' => 'completed',
            ],
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/habits/{$habit->id}/statistics");

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'statistics' => [
                    'total_scheduled_days',
                    'completed_days',
                    'missed_days',
                    'pending_days',
                    'completion_rate',
                    'current_streak',
                    'longest_streak',
                ],
            ])
            ->assertJsonPath(
                'statistics.total_scheduled_days',
                5
            )
            ->assertJsonPath(
                'statistics.completed_days',
                4
            )
            ->assertJsonPath(
                'statistics.missed_days',
                1
            )
            ->assertJsonPath(
                'statistics.pending_days',
                0
            )
            ->assertJsonPath(
                'statistics.completion_rate',
                80
            )
            ->assertJsonPath(
                'statistics.current_streak',
                2
            )
            ->assertJsonPath(
                'statistics.longest_streak',
                2
            );
    }

    public function test_user_cannot_retrieve_another_users_habit_statistics(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/habits/{$habit->id}/statistics");

        $response->assertNotFound();
    }

    public function test_unauthenticated_user_cannot_retrieve_habit_statistics(): void
    {
        $user = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->getJson(
            "/api/habits/{$habit->id}/statistics"
        );

        $response->assertUnauthorized();
    }

    public function test_statistics_endpoint_returns_zero_for_habit_that_has_not_started(): void
    {
        $user = User::factory()->create();

        $habit = Habit::factory()->create([
            'user_id' => $user->id,
            'start_date' => '2027-01-10',
            'frequency_days' => [
                'monday',
                'wednesday',
                'friday',
            ],
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/habits/{$habit->id}/statistics");

        $response->assertOk()
            ->assertJsonPath(
                'statistics.total_scheduled_days',
                0
            )
            ->assertJsonPath(
                'statistics.completed_days',
                0
            )
            ->assertJsonPath(
                'statistics.completion_rate',
                0
            );
    }
}
