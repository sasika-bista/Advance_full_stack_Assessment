<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventOccurrence;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class EventRecurrenceService
{
    /**
     * Generate occurrences for a recurring event
     * within a requested date range.
     */
    public function generateOccurrences(
        Event $event,
        string $from,
        string $to
    ): array {
        $startDate = Carbon::parse($from);
        $endDate = Carbon::parse($to);

        $eventStart = Carbon::parse($event->start_at);
        $eventEnd = Carbon::parse($event->end_at);

        // A one-time event has only one occurrence.
        if (! $event->recurrence_frequency) {
            if (
                $eventStart->betweenIncluded($startDate, $endDate)
            ) {
                return [
                    $this->formatOccurrence($event, $eventStart, $eventEnd),
                ];
            }

            return [];
        }

        $until = $event->recurrence_until
            ? Carbon::parse($event->recurrence_until)->endOfDay()
            : $endDate;

        $rangeEnd = $endDate->lessThan($until)
            ? $endDate
            : $until;

        $rangeStart = $startDate->greaterThan($eventStart)
            ? $startDate->copy()->startOfDay()
            : $eventStart->copy()->startOfDay();

        $period = CarbonPeriod::create(
            $rangeStart,
            '1 day',
            $rangeEnd->copy()->startOfDay()
        );

        $occurrences = [];

        foreach ($period as $date) {
            if ($date->lt($eventStart->copy()->startOfDay())) {
                continue;
            }

            if ($this->matchesRecurrence($event, $date)) {
                $occurrenceStart = $date->copy()->setTimeFrom(
                    $eventStart
                );

                $occurrenceEnd = $occurrenceStart->copy()->add(
                    $eventEnd->diff($eventStart)
                );

                $occurrences[] = $this->formatOccurrence(
                    $event,
                    $occurrenceStart,
                    $occurrenceEnd
                );
            }
        }

        return $this->applyExceptions($event, $occurrences);
    }

    /**
     * Check whether a date matches the event recurrence rules.
     */
    private function matchesRecurrence(
        Event $event,
        Carbon $date
    ): bool {
        $start = Carbon::parse($event->start_at)->startOfDay();

        $interval = max(1, (int) $event->recurrence_interval);

        if ($event->recurrence_frequency === 'daily') {
            $days = $start->diffInDays($date);

            return $days % $interval === 0;
        }

        if ($event->recurrence_frequency === 'weekly') {
            $weekdays = $event->recurrence_days ?? [];

            if (! in_array(strtolower($date->format('l')), $weekdays, true)) {
                return false;
            }

            $weeks = $start->copy()
                ->startOfWeek()
                ->diffInWeeks($date->copy()->startOfWeek());

            return $weeks % $interval === 0;
        }

        if ($event->recurrence_frequency === 'monthly') {
            $months = $start->diffInMonths($date);

            return $months % $interval === 0
                && $date->day === $start->day;
        }

        return false;
    }

    /**
     * Apply saved overrides and cancellations.
     */
    private function applyExceptions(
        Event $event,
        array $occurrences
    ): array {
        $exceptions = $event->eventOccurrences()
            ->with('overrideUserLocation.location')
            ->get()
            ->keyBy(
                fn (EventOccurrence $exception) =>
                    Carbon::parse($exception->original_start_at)->toDateTimeString()
            );

        $results = [];

        foreach ($occurrences as $occurrence) {
            $key = Carbon::parse($occurrence['original_start_at'])
                ->toDateTimeString();

            $exception = $exceptions->get($key);

            if ($exception?->is_cancelled) {
                continue;
            }

            if ($exception) {
                $occurrence['start_at'] =
                    $exception->override_start_at?->toDateTimeString()
                    ?? $occurrence['start_at'];

                $occurrence['end_at'] =
                    $exception->override_end_at?->toDateTimeString()
                    ?? $occurrence['end_at'];

                $occurrence['title'] =
                    $exception->override_title
                    ?? $occurrence['title'];

                $occurrence['description'] =
                    $exception->override_description
                    ?? $occurrence['description'];

                $occurrence['user_location_id'] =
                    $exception->override_user_location_id
                    ?? $occurrence['user_location_id'];
            }

            $results[] = $occurrence;
        }

        return $results;
    }

    /**
     * Format an occurrence for API responses.
     */
    private function formatOccurrence(
        Event $event,
        Carbon $start,
        Carbon $end
    ): array {
        return [
            'event_id' => $event->id,
            'original_start_at' => $start->toDateTimeString(),
            'start_at' => $start->toDateTimeString(),
            'end_at' => $end->toDateTimeString(),
            'title' => $event->title,
            'description' => $event->description,
            'user_location_id' => $event->user_location_id,
            'is_recurring' => (bool) $event->recurrence_frequency,
        ];
    }
}
