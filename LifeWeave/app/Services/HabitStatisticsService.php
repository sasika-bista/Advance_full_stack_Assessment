<?php

namespace App\Services;

use App\Models\Habit;
use Carbon\CarbonImmutable;

class HabitStatisticsService
{
    /**
     * Generate statistics for a habit from its start date until today.
     */
    public function getStatistics(Habit $habit): array
    {
        $today = CarbonImmutable::today();

        $startDate = CarbonImmutable::parse($habit->start_date)
            ->startOfDay();

        $endDate = $today;

        if ($habit->end_date !== null) {
            $habitEndDate = CarbonImmutable::parse($habit->end_date)
                ->startOfDay();

            if ($habitEndDate->lt($endDate)) {
                $endDate = $habitEndDate;
            }
        }

        if ($startDate->gt($endDate)) {
            return $this->emptyStatistics();
        }

        // Generate scheduled dates, including for archived habits.
        $scheduledDates = [];

        for (
            $date = $startDate;
            $date->lte($endDate);
            $date = $date->addDay()
        ) {
            $weekday = strtolower($date->englishDayOfWeek);

            if (in_array(
                $weekday,
                $habit->frequency_days ?? [],
                true
            )) {
                $scheduledDates[] = $date->toDateString();
            }
        }

        $logs = $habit->habitLogs()
            ->whereDate('log_date', '>=', $startDate->toDateString())
            ->whereDate('log_date', '<=', $endDate->toDateString())
            ->get()
            ->keyBy(fn ($log) => $log->log_date->toDateString());

        $completed = 0;
        $missed = 0;
        $pending = 0;

        foreach ($scheduledDates as $date) {
            $log = $logs->get($date);

            if ($log?->status === 'completed') {
                $completed++;
            } elseif ($log?->status === 'missed') {
                $missed++;
            } elseif ($date === $today->toDateString()) {
                // Today remains pending until it is completed or missed.
                $pending++;
            } else {
                // An unlogged scheduled day in the past counts as missed.
                $missed++;
            }
        }

        $totalScheduled = count($scheduledDates);

        $completionRate = $totalScheduled > 0
            ? round(($completed / $totalScheduled) * 100, 2)
            : 0;

        return [
            'total_scheduled_days' => $totalScheduled,
            'completed_days' => $completed,
            'missed_days' => $missed,
            'pending_days' => $pending,
            'completion_rate' => $completionRate,
            'current_streak' => $this->getCurrentStreak(
                $scheduledDates,
                $logs,
                $today->toDateString()
            ),
            'longest_streak' => $this->getLongestStreak(
                $scheduledDates,
                $logs
            ),
        ];
    }

    /**
     * Calculate consecutive completed scheduled days.
     */
    private function getCurrentStreak(
        array $scheduledDates,
        $logs,
        string $today
    ): int {
        $streak = 0;

        foreach (array_reverse($scheduledDates) as $date) {
            $log = $logs->get($date);

            // An uncompleted current day is not counted yet.
            if ($date === $today && $log === null) {
                continue;
            }

            if ($log?->status !== 'completed') {
                break;
            }

            $streak++;
        }

        return $streak;
    }

    /**
     * Find the highest consecutive completed scheduled-day streak.
     */
    private function getLongestStreak(
        array $scheduledDates,
        $logs
    ): int {
        $currentStreak = 0;
        $longestStreak = 0;

        foreach ($scheduledDates as $date) {
            $log = $logs->get($date);

            if ($log?->status === 'completed') {
                $currentStreak++;

                $longestStreak = max(
                    $longestStreak,
                    $currentStreak
                );
            } else {
                $currentStreak = 0;
            }
        }

        return $longestStreak;
    }

    private function emptyStatistics(): array
    {
        return [
            'total_scheduled_days' => 0,
            'completed_days' => 0,
            'missed_days' => 0,
            'pending_days' => 0,
            'completion_rate' => 0,
            'current_streak' => 0,
            'longest_streak' => 0,
        ];
    }
}
