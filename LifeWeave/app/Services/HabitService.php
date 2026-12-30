<?php

namespace App\Services;

use App\Models\Habit;
use Carbon\CarbonImmutable;
use DateTimeInterface;

class HabitService
{
    /**
     * Check whether a habit is scheduled on a particular date.
     */
    public function isScheduledOn(
        Habit $habit,
        string|DateTimeInterface $date
    ): bool {
        if ($habit->status !== 'active') {
            return false;
        }

        $date = CarbonImmutable::parse($date)->startOfDay();

        $startDate = CarbonImmutable::parse($habit->start_date)
            ->startOfDay();

        if ($date->lt($startDate)) {
            return false;
        }

        if ($habit->end_date !== null) {
            $endDate = CarbonImmutable::parse($habit->end_date)
                ->startOfDay();

            if ($date->gt($endDate)) {
                return false;
            }
        }

        $weekday = strtolower($date->englishDayOfWeek);

        return in_array(
            $weekday,
            $habit->frequency_days ?? [],
            true
        );
    }

    /**
     * Generate all scheduled dates within a date range.
     *
     * Both the start and end dates are inclusive.
     */
    public function getScheduledDates(
        Habit $habit,
        string|DateTimeInterface $from,
        string|DateTimeInterface $to
    ): array {
        $from = CarbonImmutable::parse($from)->startOfDay();
        $to = CarbonImmutable::parse($to)->startOfDay();

        if ($from->gt($to)) {
            return [];
        }

        $scheduledDates = [];

        for (
            $date = $from;
            $date->lte($to);
            $date = $date->addDay()
        ) {
            if ($this->isScheduledOn($habit, $date)) {
                $scheduledDates[] = $date->toDateString();
            }
        }

        return $scheduledDates;
    }

    /**
     * Archive a habit.
     */
    public function archive(Habit $habit): Habit
    {
        $habit->update([
            'status' => 'archived',
        ]);

        return $habit;
    }

    /**
     * Restore an archived habit.
     */
    public function restore(Habit $habit): Habit
    {
        $habit->update([
            'status' => 'active',
        ]);

        return $habit;
    }
}
