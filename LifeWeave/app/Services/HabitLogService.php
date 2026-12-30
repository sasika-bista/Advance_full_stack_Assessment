<?php

namespace App\Services;

use App\Models\Habit;
use App\Models\HabitLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HabitLogService
{
    public function __construct(
        private HabitService $habitService
    ) {}

    /**
     * Create a completed or missed habit log.
     */
    public function createLog(
        Habit $habit,
        string $logDate,
        string $status
    ): HabitLog {
        $date = Carbon::parse($logDate)->startOfDay();

        if ($habit->status !== 'active') {
            throw ValidationException::withMessages([
                'habit_id' => 'Logs can only be created for active habits.',
            ]);
        }

        if (! $this->habitService->isScheduledOn($habit, $date)) {
            throw ValidationException::withMessages([
                'log_date' => 'The selected date is outside the habit schedule.',
            ]);
        }

        if ($date->gt(now()->startOfDay())) {
            throw ValidationException::withMessages([
                'log_date' => 'You cannot record a habit log for a future date.',
            ]);
        }

        $exists = $habit->habitLogs()
            ->whereDate('log_date', $date->toDateString())
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'log_date' => 'A log already exists for this habit and date.',
            ]);
        }

        return DB::transaction(function () use ($habit, $date, $status) {
            return $habit->habitLogs()->create([
                'log_date' => $date->toDateString(),
                'status' => $status,
            ]);
        });
    }

    /**
     * Update an existing habit log.
     */
    public function updateLog(
        HabitLog $habitLog,
        array $data
    ): HabitLog {
        if (
            $habitLog->status === 'missed' &&
            ($data['status'] ?? null) === 'completed'
        ) {
            throw ValidationException::withMessages([
                'status' => 'A missed habit log cannot be changed to completed.',
            ]);
        }

        $habitLog->update($data);

        return $habitLog->fresh();
    }

    /**
     * Automatically create missed logs for past scheduled dates.
     *
     * Existing logs are preserved.
     */
    public function markMissedDates(
        Habit $habit,
        string $from,
        string $to
    ): int {
        if ($habit->status !== 'active') {
            return 0;
        }

        $yesterday = now()->startOfDay()->subDay();

        $toDate = Carbon::parse($to)->startOfDay();

        if ($toDate->gt($yesterday)) {
            $toDate = $yesterday;
        }

        $scheduledDates = $this->habitService->getScheduledDates(
            $habit,
            $from,
            $toDate
        );

        $created = 0;

        foreach ($scheduledDates as $date) {
            $exists = $habit->habitLogs()
                ->whereDate('log_date', $date)
                ->exists();

            if (! $exists) {
                $habit->habitLogs()->create([
                    'log_date' => $date,
                    'status' => 'missed',
                ]);

                $created++;
            }
        }

        return $created;
    }

    /**
     * Retrieve habit logs within a date range.
     */
    public function getLogsBetween(
        Habit $habit,
        string $from,
        string $to
    ): Collection {
        return $habit->habitLogs()
            ->whereDate('log_date', '>=', $from)
            ->whereDate('log_date', '<=', $to)
            ->orderBy('log_date')
            ->get();
    }

    /**
     * Delete a habit log.
     */
    public function deleteLog(HabitLog $habitLog): bool
    {
        return (bool) $habitLog->delete();
    }
}
