<?php

namespace Tests\Unit;

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use App\Services\HabitLogService;
use App\Services\HabitService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HabitLogServiceTest extends TestCase
{
    use RefreshDatabase;

    private HabitLogService $habitLogService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->habitLogService = new HabitLogService(
            new HabitService()
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createHabit(array $overrides = []): Habit
    {
        $user = User::factory()->create();

        $habit = new Habit(array_merge([
            'title' => 'Exercise',
            'description' => 'Daily exercise',
            'frequency_days' => ['monday', 'wednesday', 'friday'],
            'start_date' => '2027-01-01',
            'end_date' => null,
            'status' => 'active',
        ], $overrides));

        $habit->user()->associate($user);
        $habit->save();

        return $habit;
    }

    public function test_it_creates_a_completed_habit_log(): void
    {
        Carbon::setTestNow('2027-01-04 12:00:00');

        $habit = $this->createHabit();

        $log = $this->habitLogService->createLog(
            $habit,
            '2027-01-04',
            'completed'
        );

        $this->assertDatabaseHas('habit_logs', [
            'id' => $log->id,
            'habit_id' => $habit->id,
            'status' => 'completed',
        ]);
    }

    public function test_it_creates_a_missed_habit_log(): void
    {
        Carbon::setTestNow('2027-01-04 12:00:00');

        $habit = $this->createHabit();

        $log = $this->habitLogService->createLog(
            $habit,
            '2027-01-04',
            'missed'
        );

        $this->assertEquals('missed', $log->status);
    }

    public function test_it_cannot_create_a_log_for_an_archived_habit(): void
    {
        Carbon::setTestNow('2027-01-04 12:00:00');

        $habit = $this->createHabit([
            'status' => 'archived',
        ]);

        $this->expectException(ValidationException::class);

        $this->habitLogService->createLog(
            $habit,
            '2027-01-04',
            'completed'
        );
    }

    public function test_it_cannot_create_a_log_on_an_unscheduled_day(): void
    {
        Carbon::setTestNow('2027-01-04 12:00:00');

        $habit = $this->createHabit();

        $this->expectException(ValidationException::class);

        $this->habitLogService->createLog(
            $habit,
            '2027-01-05',
            'completed'
        );
    }

    public function test_it_cannot_create_a_log_for_a_future_date(): void
    {
        Carbon::setTestNow('2027-01-04 12:00:00');

        $habit = $this->createHabit();

        $this->expectException(ValidationException::class);

        $this->habitLogService->createLog(
            $habit,
            '2027-01-06',
            'completed'
        );
    }

    public function test_it_cannot_create_a_log_before_the_habit_start_date(): void
    {
        Carbon::setTestNow('2027-01-04 12:00:00');

        $habit = $this->createHabit([
            'start_date' => '2027-01-06',
        ]);

        $this->expectException(ValidationException::class);

        $this->habitLogService->createLog(
            $habit,
            '2027-01-04',
            'completed'
        );
    }

    public function test_it_cannot_create_a_log_after_the_habit_end_date(): void
    {
        Carbon::setTestNow('2027-01-04 12:00:00');

        $habit = $this->createHabit([
            'end_date' => '2027-01-03',
        ]);

        $this->expectException(ValidationException::class);

        $this->habitLogService->createLog(
            $habit,
            '2027-01-04',
            'completed'
        );
    }

    public function test_it_cannot_create_duplicate_logs_for_the_same_date(): void
    {
        Carbon::setTestNow('2027-01-04 12:00:00');

        $habit = $this->createHabit();

        $this->habitLogService->createLog(
            $habit,
            '2027-01-04',
            'completed'
        );

        $this->expectException(ValidationException::class);

        $this->habitLogService->createLog(
            $habit,
            '2027-01-04',
            'completed'
        );
    }

    public function test_it_can_change_a_completed_log_to_missed(): void
    {
        $habit = $this->createHabit();

        $log = $habit->habitLogs()->create([
            'log_date' => '2027-01-04',
            'status' => 'completed',
        ]);

        $updatedLog = $this->habitLogService->updateLog($log, [
            'status' => 'missed',
        ]);

        $this->assertEquals('missed', $updatedLog->status);
    }

    public function test_it_cannot_change_a_missed_log_to_completed(): void
    {
        $habit = $this->createHabit();

        $log = $habit->habitLogs()->create([
            'log_date' => '2027-01-04',
            'status' => 'missed',
        ]);

        $this->expectException(ValidationException::class);

        $this->habitLogService->updateLog($log, [
            'status' => 'completed',
        ]);
    }

    public function test_it_marks_past_scheduled_dates_as_missed(): void
    {
        Carbon::setTestNow('2027-01-11 12:00:00');

        $habit = $this->createHabit();

        $created = $this->habitLogService->markMissedDates(
            $habit,
            '2027-01-04',
            '2027-01-11'
        );

        // Monday, Wednesday and Friday before today.
        $this->assertEquals(3, $created);

        $this->assertDatabaseCount('habit_logs', 3);
        $this->assertDatabaseHas('habit_logs', [
            'habit_id' => $habit->id,
            'log_date' => '2027-01-04 00:00:00',
            'status' => 'missed',
        ]);

        $this->assertDatabaseHas('habit_logs', [
            'habit_id' => $habit->id,
            'log_date' => '2027-01-06 00:00:00',
            'status' => 'missed',
        ]);

        $this->assertDatabaseHas('habit_logs', [
            'habit_id' => $habit->id,
            'log_date' => '2027-01-08 00:00:00',
            'status' => 'missed',
        ]);
    }

    public function test_it_does_not_mark_today_or_future_dates_as_missed(): void
    {
        Carbon::setTestNow('2027-01-11 12:00:00');

        $habit = $this->createHabit([
            'frequency_days' => ['monday'],
        ]);

        $created = $this->habitLogService->markMissedDates(
            $habit,
            '2027-01-11',
            '2027-01-18'
        );

        $this->assertEquals(0, $created);
        $this->assertDatabaseCount('habit_logs', 0);
    }

    public function test_it_does_not_mark_dates_as_missed_for_archived_habits(): void
    {
        Carbon::setTestNow('2027-01-11 12:00:00');

        $habit = $this->createHabit([
            'status' => 'archived',
        ]);

        $created = $this->habitLogService->markMissedDates(
            $habit,
            '2027-01-04',
            '2027-01-10'
        );

        $this->assertEquals(0, $created);
    }

    public function test_it_preserves_existing_logs_when_marking_missed_dates(): void
    {
        Carbon::setTestNow('2027-01-11 12:00:00');

        $habit = $this->createHabit();

        $habit->habitLogs()->create([
            'log_date' => '2027-01-04',
            'status' => 'completed',
        ]);

        $created = $this->habitLogService->markMissedDates(
            $habit,
            '2027-01-04',
            '2027-01-10'
        );

        // January 4 already has a completed log.
        $this->assertEquals(2, $created);

        $this->assertDatabaseCount('habit_logs', 3);

        $this->assertDatabaseHas('habit_logs', [
            'habit_id' => $habit->id,
            'log_date' => '2027-01-04 00:00:00',
            'status' => 'completed',
        ]);
    }

    public function test_it_returns_logs_between_two_dates(): void
    {
        $habit = $this->createHabit();

        $habit->habitLogs()->createMany([
            [
                'log_date' => '2027-01-04',
                'status' => 'completed',
            ],
            [
                'log_date' => '2027-01-06',
                'status' => 'missed',
            ],
            [
                'log_date' => '2027-01-08',
                'status' => 'completed',
            ],
        ]);

        $logs = $this->habitLogService->getLogsBetween(
            $habit,
            '2027-01-05',
            '2027-01-08'
        );

        $this->assertCount(2, $logs);
    }

    public function test_it_deletes_a_habit_log(): void
    {
        $habit = $this->createHabit();

        $log = $habit->habitLogs()->create([
            'log_date' => '2027-01-04',
            'status' => 'completed',
        ]);

        $result = $this->habitLogService->deleteLog($log);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('habit_logs', [
            'id' => $log->id,
        ]);
    }
}
