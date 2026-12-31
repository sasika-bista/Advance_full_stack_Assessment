<?php

namespace Tests\Unit;

use App\Models\Habit;
use App\Models\User;
use App\Services\HabitStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitStatisticsServiceTest extends TestCase
{
    use RefreshDatabase;

    private HabitStatisticsService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(HabitStatisticsService::class);
    }

    private function createHabit(array $attributes = []): Habit
    {
        return Habit::factory()->create(array_merge([
            'start_date' => '2026-12-01',
            'end_date' => null,
            'frequency_days' => [
                'monday',
                'wednesday',
                'friday',
            ],
            'status' => 'active',
        ], $attributes));
    }

    private function createLog(
        Habit $habit,
        string $date,
        string $status
    ): void {
        $habit->habitLogs()->create([
            'log_date' => $date,
            'status' => $status,
        ]);
    }

    public function test_it_returns_zero_statistics_when_habit_has_not_started(): void
    {
        $habit = $this->createHabit([
            'start_date' => now()->addDays(5)->toDateString(),
        ]);

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(0, $statistics['total_scheduled_days']);
        $this->assertSame(0, $statistics['completed_days']);
        $this->assertSame(0, $statistics['missed_days']);
        $this->assertSame(0, $statistics['pending_days']);
        $this->assertSame(0, $statistics['completion_rate']);
        $this->assertSame(0, $statistics['current_streak']);
        $this->assertSame(0, $statistics['longest_streak']);
    }

    public function test_it_counts_completed_missed_and_pending_days(): void
    {
        $today = now()->startOfDay();

        $habit = $this->createHabit([
            'start_date' => $today->copy()->subDays(2)->toDateString(),
            'frequency_days' => [
                strtolower($today->copy()->subDays(2)->format('l')),
                strtolower($today->copy()->subDay()->format('l')),
                strtolower($today->format('l')),
            ],
        ]);

        $this->createLog(
            $habit,
            $today->copy()->subDays(2)->toDateString(),
            'completed'
        );

        $this->createLog(
            $habit,
            $today->copy()->subDay()->toDateString(),
            'missed'
        );

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(3, $statistics['total_scheduled_days']);
        $this->assertSame(1, $statistics['completed_days']);
        $this->assertSame(1, $statistics['missed_days']);
        $this->assertSame(1, $statistics['pending_days']);
        $this->assertSame(33.33, $statistics['completion_rate']);
    }

    public function test_it_calculates_completion_rate_correctly(): void
    {
        $today = now()->startOfDay();

        $habit = $this->createHabit([
            'start_date' => $today->copy()->subDays(2)->toDateString(),
            'frequency_days' => [
                strtolower($today->copy()->subDays(2)->format('l')),
                strtolower($today->copy()->subDay()->format('l')),
                strtolower($today->format('l')),
            ],
        ]);

        $this->createLog(
            $habit,
            $today->copy()->subDays(2)->toDateString(),
            'completed'
        );

        $this->createLog(
            $habit,
            $today->copy()->subDay()->toDateString(),
            'completed'
        );

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(66.67, $statistics['completion_rate']);
    }

    public function test_it_calculates_current_streak(): void
    {
        $today = now()->startOfDay();

        $habit = $this->createHabit([
            'start_date' => $today->copy()->subDays(4)->toDateString(),
            'frequency_days' => [
                strtolower($today->copy()->subDays(4)->format('l')),
                strtolower($today->copy()->subDays(2)->format('l')),
                strtolower($today->format('l')),
            ],
        ]);

        $this->createLog(
            $habit,
            $today->copy()->subDays(4)->toDateString(),
            'completed'
        );

        $this->createLog(
            $habit,
            $today->copy()->subDays(2)->toDateString(),
            'completed'
        );

        // Today is pending and should not break the current streak.

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(2, $statistics['current_streak']);
    }

    public function test_it_calculates_longest_streak(): void
    {
        $today = now()->startOfDay();

        $habit = $this->createHabit([
            'start_date' => $today->copy()->subDays(6)->toDateString(),
            'frequency_days' => [
                strtolower($today->copy()->subDays(6)->format('l')),
                strtolower($today->copy()->subDays(4)->format('l')),
                strtolower($today->copy()->subDays(2)->format('l')),
                strtolower($today->format('l')),
            ],
        ]);

        foreach ([
            $today->copy()->subDays(6),
            $today->copy()->subDays(4),
            $today->copy()->subDays(2),
        ] as $date) {
            $this->createLog(
                $habit,
                $date->toDateString(),
                'completed'
            );
        }

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(3, $statistics['longest_streak']);
    }

    public function test_missed_day_breaks_a_streak(): void
    {
        $today = now()->startOfDay();

        $habit = $this->createHabit([
            'start_date' => $today->copy()->subDays(4)->toDateString(),
            'frequency_days' => [
                strtolower($today->copy()->subDays(4)->format('l')),
                strtolower($today->copy()->subDays(2)->format('l')),
                strtolower($today->format('l')),
            ],
        ]);

        $this->createLog(
            $habit,
            $today->copy()->subDays(4)->toDateString(),
            'completed'
        );

        $this->createLog(
            $habit,
            $today->copy()->subDays(2)->toDateString(),
            'missed'
        );

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(0, $statistics['current_streak']);
        $this->assertSame(1, $statistics['longest_streak']);
    }

    public function test_it_does_not_count_future_scheduled_days(): void
    {
        $today = now()->startOfDay();

        $habit = $this->createHabit([
            'start_date' => $today->toDateString(),
            'frequency_days' => [
                strtolower($today->format('l')),
                strtolower($today->copy()->addDay()->format('l')),
            ],
        ]);

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(1, $statistics['total_scheduled_days']);
        $this->assertSame(1, $statistics['pending_days']);
    }

    public function test_it_respects_habit_end_date(): void
    {
        $today = now()->startOfDay();

        $habit = $this->createHabit([
            'start_date' => $today->copy()->subDays(5)->toDateString(),
            'end_date' => $today->copy()->subDays(2)->toDateString(),
            'frequency_days' => [
                strtolower($today->copy()->subDays(5)->format('l')),
                strtolower($today->copy()->subDays(4)->format('l')),
                strtolower($today->copy()->subDays(3)->format('l')),
                strtolower($today->copy()->subDays(2)->format('l')),
                strtolower($today->copy()->subDay()->format('l')),
            ],
        ]);

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(4, $statistics['total_scheduled_days']);
    }

    public function test_it_counts_unlogged_past_scheduled_days_as_missed(): void
    {
        $today = now()->startOfDay();

        $habit = $this->createHabit([
            'start_date' => $today->copy()->subDays(2)->toDateString(),
            'frequency_days' => [
                strtolower($today->copy()->subDays(2)->format('l')),
                strtolower($today->copy()->subDay()->format('l')),
                strtolower($today->format('l')),
            ],
        ]);

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(2, $statistics['missed_days']);
        $this->assertSame(1, $statistics['pending_days']);
    }

    public function test_it_calculates_statistics_for_archived_habits(): void
    {
        $today = now()->startOfDay();

        $habit = $this->createHabit([
            'start_date' => $today->copy()->subDays(2)->toDateString(),
            'status' => 'archived',
            'frequency_days' => [
                strtolower($today->copy()->subDays(2)->format('l')),
                strtolower($today->copy()->subDay()->format('l')),
            ],
        ]);

        $this->createLog(
            $habit,
            $today->copy()->subDays(2)->toDateString(),
            'completed'
        );

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(2, $statistics['total_scheduled_days']);
        $this->assertSame(1, $statistics['completed_days']);
        $this->assertSame(1, $statistics['missed_days']);
    }

    public function test_it_returns_zero_completion_rate_when_no_days_are_scheduled(): void
    {
        $habit = $this->createHabit([
            'start_date' => now()->toDateString(),
            'frequency_days' => [],
        ]);

        $statistics = $this->service->getStatistics($habit);

        $this->assertSame(0, $statistics['total_scheduled_days']);
        $this->assertSame(0, $statistics['completion_rate']);
    }
}
