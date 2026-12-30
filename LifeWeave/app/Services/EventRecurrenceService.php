<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventOccurrence;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventRecurrenceService
{
    /**
     * Generate occurrences within a requested date range.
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

        if (! $event->recurrence_frequency) {
            if ($eventStart->betweenIncluded($startDate, $endDate)) {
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

        if ($rangeStart->greaterThan($rangeEnd)) {
            return [];
        }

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
                $occurrenceStart = $date->copy()->setTimeFrom($eventStart);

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
     * Check whether a date matches the recurrence rules.
     */
    private function matchesRecurrence(
        Event $event,
        Carbon $date
    ): bool {
        $start = Carbon::parse($event->start_at)->startOfDay();

        $interval = max(1, (int) $event->recurrence_interval);

        if ($event->recurrence_frequency === 'daily') {
            return $start->diffInDays($date) % $interval === 0;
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
            ->get()
            ->keyBy(
                fn (EventOccurrence $exception) =>
                    Carbon::parse($exception->original_start_at)
                        ->toDateTimeString()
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
     * Update one occurrence only.
     */
    public function updateThisOccurrence(
        Event $event,
        string $originalStartAt,
        array $attributes
    ): EventOccurrence {
        $this->ensureOccurrenceExists($event, $originalStartAt);

        $allowed = [
            'start_at' => 'override_start_at',
            'end_at' => 'override_end_at',
            'title' => 'override_title',
            'description' => 'override_description',
            'user_location_id' => 'override_user_location_id',
        ];

        $overrides = [];

        foreach ($allowed as $input => $column) {
            if (array_key_exists($input, $attributes)) {
                $overrides[$column] = $attributes[$input];
            }
        }

        if (isset($overrides['override_start_at'])) {
            $overrides['override_start_at'] = Carbon::parse(
                $overrides['override_start_at']
            );
        }

        if (isset($overrides['override_end_at'])) {
            $overrides['override_end_at'] = Carbon::parse(
                $overrides['override_end_at']
            );
        }

        return $event->eventOccurrences()->updateOrCreate(
            [
                'original_start_at' => Carbon::parse($originalStartAt),
            ],
            array_merge($overrides, [
                'is_cancelled' => false,
            ])
        );
    }

    /**
     * Update this occurrence and all future occurrences.
     *
     * The original series ends before the selected occurrence.
     * A new series begins at the selected occurrence.
     */

    public function updateThisAndFutureOccurrences(
        Event $event,
        string $originalStartAt,
        array $attributes
    ): Event {
        $originalStart = Carbon::parse($originalStartAt);

        $this->ensureOccurrenceExists($event, $originalStartAt);

        if (! $event->recurrence_frequency) {
            throw ValidationException::withMessages([
                'scope' => 'This operation requires a recurring event.',
            ]);
        }

        return DB::transaction(function () use (
            $event,
            $originalStart,
            $attributes
        ) {
            // Preserve the original series information before splitting.
            $originalRecurrenceUntil = $event->recurrence_until?->toDateString();

            $originalEventStart = Carbon::parse($event->start_at);
            $originalEventEnd = Carbon::parse($event->end_at);

            $duration = $originalEventStart->diffInSeconds(
                $originalEventEnd
            );

            $exceptions = $event->eventOccurrences()
                ->where('original_start_at', '>=', $originalStart)
                ->get();

            // End the old series before the selected occurrence.
            if ($originalStart->isSameDay($originalEventStart)) {
                $event->delete();
            } else {
                $event->update([
                    'recurrence_until' => $originalStart
                        ->copy()
                        ->subDay()
                        ->toDateString(),
                ]);
            }

            // Calculate the start of the new series.
            $newStart = $originalEventStart->copy()->setDate(
                $originalStart->year,
                $originalStart->month,
                $originalStart->day
            );

            if (array_key_exists('start_at', $attributes)) {
                $providedStart = Carbon::parse($attributes['start_at']);

                $newStart->setTime(
                    $providedStart->hour,
                    $providedStart->minute,
                    $providedStart->second
                );
            }

            // Preserve the original event duration unless a new end is supplied.
            $newEnd = $newStart->copy()->addSeconds($duration);

            if (array_key_exists('end_at', $attributes)) {
                $newEnd = Carbon::parse($attributes['end_at']);
            }

            // Create the new series.
            $newEvent = $event->replicate();

            $newEvent->start_at = $newStart;
            $newEvent->end_at = $newEnd;

            $newEvent->fill(collect($attributes)->only([
                'title',
                'description',
                'user_location_id',
                'recurrence_frequency',
                'recurrence_interval',
                'recurrence_days',
            ])->all());

            // The new series keeps the original end date,
            // unless the user explicitly provides another one.
            $newEvent->recurrence_until = array_key_exists(
                'recurrence_until',
                $attributes
            )
                ? $attributes['recurrence_until']
                : $originalRecurrenceUntil;

            $newEvent->save();

            // Move future exceptions to the new series.
            foreach ($exceptions as $exception) {
                $exception->event_id = $newEvent->id;
                $exception->save();
            }

            return $newEvent->fresh();
        });
    }


    /**
     * Update the entire recurring series.
     */
    public function updateAllOccurrences(
        Event $event,
        array $attributes
    ): Event {
        return DB::transaction(function () use ($event, $attributes) {
            $oldStart = Carbon::parse($event->start_at);

            $event->update($attributes);

            if (array_key_exists('start_at', $attributes)) {
                $newStart = Carbon::parse($attributes['start_at']);

                $secondsDifference = $oldStart->diffInSeconds(
                    $newStart,
                    false
                );

                // Shift exception dates and their explicit time overrides.
                foreach ($event->eventOccurrences as $exception) {
                    $exception->original_start_at = Carbon::parse(
                        $exception->original_start_at
                    )->addSeconds($secondsDifference);

                    if ($exception->override_start_at) {
                        $exception->override_start_at = Carbon::parse(
                            $exception->override_start_at
                        )->addSeconds($secondsDifference);
                    }

                    if ($exception->override_end_at) {
                        $exception->override_end_at = Carbon::parse(
                            $exception->override_end_at
                        )->addSeconds($secondsDifference);
                    }

                    $exception->save();
                }
            }

            return $event->fresh();
        });
    }

    /**
     * Delete one occurrence only.
     */
    public function deleteThisOccurrence(
        Event $event,
        string $originalStartAt
    ): EventOccurrence {
        $this->ensureOccurrenceExists($event, $originalStartAt);

        return $event->eventOccurrences()->updateOrCreate(
            [
                'original_start_at' => Carbon::parse($originalStartAt),
            ],
            [
                'is_cancelled' => true,
            ]
        );
    }

    /**
     * Delete this occurrence and all future occurrences.
     */
    public function deleteThisAndFutureOccurrences(
        Event $event,
        string $originalStartAt
    ): void {
        $originalStart = Carbon::parse($originalStartAt);

        $this->ensureOccurrenceExists($event, $originalStartAt);

        DB::transaction(function () use ($event, $originalStart) {
            $eventStart = Carbon::parse($event->start_at);

            if ($originalStart->isSameDay($eventStart)) {
                $event->delete();

                return;
            }

            $event->update([
                'recurrence_until' => $originalStart
                    ->copy()
                    ->subDay()
                    ->toDateString(),
            ]);

            // Remove exceptions belonging to the deleted future.
            $event->eventOccurrences()
                ->where('original_start_at', '>=', $originalStart)
                ->delete();
        });
    }

    /**
     * Delete the entire event series.
     */
    public function deleteAllOccurrences(Event $event): void
    {
        $event->delete();
    }

    /**
     * Ensure the selected date is a valid occurrence.
     */

    private function ensureOccurrenceExists(
        Event $event,
        string $originalStartAt
    ): void {
        $selectedDate = Carbon::parse($originalStartAt);
        $eventStart = Carbon::parse($event->start_at);

        $isValid = false;

        // A one-time event must match its exact original start.
        if (! $event->recurrence_frequency) {
            $isValid = $selectedDate->equalTo($eventStart);
        } else {
            // The selected occurrence cannot be before the series starts.
            $isAfterStart = $selectedDate->greaterThanOrEqualTo($eventStart);

            // Check the recurrence end date.
            $isBeforeEnd = ! $event->recurrence_until
                || $selectedDate->lessThanOrEqualTo(
                    Carbon::parse($event->recurrence_until)->endOfDay()
                );

            // The selected occurrence must have the original event time.
            $hasCorrectTime = $selectedDate->format('H:i:s')
                === $eventStart->format('H:i:s');

            // Check the recurrence pattern directly.
            // This deliberately ignores cancellation exceptions.
            $matchesPattern = $this->matchesRecurrence(
                $event,
                $selectedDate->copy()->startOfDay()
            );

            $isValid = $isAfterStart
                && $isBeforeEnd
                && $hasCorrectTime
                && $matchesPattern;
        }

        if (! $isValid) {
            throw ValidationException::withMessages([
                'original_start_at' =>
                    'The selected date is not a valid occurrence of this event.',
            ]);
        }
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
