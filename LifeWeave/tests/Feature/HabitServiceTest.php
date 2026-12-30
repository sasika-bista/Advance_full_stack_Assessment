<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\User;
use App\Services\HabitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitServiceTest extends TestCase
{
    use RefreshDatabase;

    private HabitService $habitService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->habitService = new HabitService();
    }

    private function createHabit(array $overrides = []): Habit
    {
        $user = User::factory()->create();

        return Habit::factory()->create(array_merge([
            'user_id' => $user->id,
            'title' => 'Read books',
            'frequency_days' => [
                'monday',
                'wednesday',
                'friday',
            ],
            'start_date' => '2027-01-01',
            'end_date' => null,
            'status' => 'active',
        ], $overrides));
    }

    // Schedule calculation tests

    public function test_habit_is_scheduled_on_selected_weekday(): void
    {
        $habit = $this->createHabit();

        // Monday
        $result = $this->habitService->isScheduledOn(
            $habit,
            '2027-01-04'
        );

        $this->assertTrue($result);
    }

    public function test_habit_is_not_scheduled_on_unselected_weekday(): void
    {
        $habit = $this->createHabit();

        // Tuesday
        $result = $this->habitService->isScheduledOn(
            $habit,
            '2027-01-05'
        );

        $this->assertFalse($result);
    }

    public function test_habit_is_not_scheduled_before_start_date(): void
    {
        $habit = $this->createHabit([
            'start_date' => '2027-01-04',
        ]);

        $result = $this->habitService->isScheduledOn(
            $habit,
            '2027-01-01'
        );

        $this->assertFalse($result);
    }

    public function test_habit_is_not_scheduled_after_end_date(): void
    {
        $habit = $this->createHabit([
            'end_date' => '2027-01-04',
        ]);

        // Friday, but after the end date.
        $result = $this->habitService->isScheduledOn(
            $habit,
            '2027-01-08'
        );

        $this->assertFalse($result);
    }

    public function test_archived_habit_is_not_scheduled(): void
    {
        $habit = $this->createHabit([
            'status' => 'archived',
        ]);

        $result = $this->habitService->isScheduledOn(
            $habit,
            '2027-01-04'
        );

        $this->assertFalse($result);
    }

    // Scheduled date generation tests

    public function test_it_generates_all_scheduled_dates_in_range(): void
    {
        $habit = $this->createHabit();

        $dates = $this->habitService->getScheduledDates(
            $habit,
            '2027-01-04',
            '2027-01-10'
        );

        $this->assertEquals([
            '2027-01-04',
            '2027-01-06',
            '2027-01-08',
        ], $dates);
    }

    public function test_it_returns_empty_array_when_from_date_is_after_to_date(): void
    {
        $habit = $this->createHabit();

        $dates = $this->habitService->getScheduledDates(
            $habit,
            '2027-01-10',
            '2027-01-04'
        );

        $this->assertSame([], $dates);
    }

    public function test_archived_habit_returns_no_scheduled_dates(): void
    {
        $habit = $this->createHabit([
            'status' => 'archived',
        ]);

        $dates = $this->habitService->getScheduledDates(
            $habit,
            '2027-01-04',
            '2027-01-10'
        );

        $this->assertSame([], $dates);
    }

    // Archive and restore tests

    public function test_it_can_archive_a_habit(): void
    {
        $habit = $this->createHabit();

        $result = $this->habitService->archive($habit);

        $this->assertEquals('archived', $result->status);

        $this->assertDatabaseHas('habits', [
            'id' => $habit->id,
            'status' => 'archived',
        ]);
    }

    public function test_it_can_restore_an_archived_habit(): void
    {
        $habit = $this->createHabit([
            'status' => 'archived',
        ]);

        $result = $this->habitService->restore($habit);

        $this->assertEquals('active', $result->status);

        $this->assertDatabaseHas('habits', [
            'id' => $habit->id,
            'status' => 'active',
        ]);
    }
}
