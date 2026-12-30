<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventOccurrence;
use App\Models\User;
use App\Services\EventRecurrenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventRecurrenceServiceTest extends TestCase
{
    use RefreshDatabase;

    private EventRecurrenceService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(EventRecurrenceService::class);
    }

    private function createEvent(array $attributes = []): Event
    {
        $user = User::factory()->create();

        return Event::factory()->create(array_merge([
            'user_id' => $user->id,
            'title' => 'Test Event',
            'start_at' => '2026-12-28 09:00:00',
            'end_at' => '2026-12-28 10:00:00',
            'recurrence_frequency' => null,
            'recurrence_interval' => 1,
            'recurrence_days' => null,
            'recurrence_until' => null,
        ], $attributes));
    }

    // --------------------------------------------------
    // OCCURRENCE GENERATION TESTS
    // --------------------------------------------------

    public function test_it_generates_a_one_time_event(): void
    {
        $event = $this->createEvent();

        $results = $this->service->generateOccurrences(
            $event,
            '2026-12-28 00:00:00',
            '2026-12-28 23:59:59'
        );

        $this->assertCount(1, $results);
        $this->assertSame('Test Event', $results[0]['title']);
        $this->assertSame('2026-12-28 09:00:00', $results[0]['start_at']);
    }

    public function test_it_returns_no_one_time_event_outside_requested_range(): void
    {
        $event = $this->createEvent();

        $results = $this->service->generateOccurrences(
            $event,
            '2026-12-29 00:00:00',
            '2026-12-30 23:59:59'
        );

        $this->assertCount(0, $results);
    }

    public function test_it_generates_daily_occurrences(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $results = $this->service->generateOccurrences(
            $event,
            '2026-12-28',
            '2026-12-31'
        );

        $this->assertCount(4, $results);

        $this->assertSame([
            '2026-12-28 09:00:00',
            '2026-12-29 09:00:00',
            '2026-12-30 09:00:00',
            '2026-12-31 09:00:00',
        ], array_column($results, 'start_at'));
    }

    public function test_it_generates_daily_occurrences_using_interval(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
            'recurrence_interval' => 2,
        ]);

        $results = $this->service->generateOccurrences(
            $event,
            '2026-12-28',
            '2027-01-03'
        );

        $this->assertSame([
            '2026-12-28 09:00:00',
            '2026-12-30 09:00:00',
            '2027-01-01 09:00:00',
            '2027-01-03 09:00:00',
        ], array_column($results, 'start_at'));
    }

    public function test_it_generates_weekly_occurrences_on_selected_days(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'weekly',
            'recurrence_days' => ['monday', 'wednesday'],
        ]);

        $results = $this->service->generateOccurrences(
            $event,
            '2026-12-28',
            '2027-01-06'
        );

        $this->assertSame([
            '2026-12-28 09:00:00',
            '2026-12-30 09:00:00',
            '2027-01-04 09:00:00',
            '2027-01-06 09:00:00',
        ], array_column($results, 'start_at'));
    }

    public function test_it_generates_weekly_occurrences_using_interval(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'weekly',
            'recurrence_interval' => 2,
            'recurrence_days' => ['monday'],
        ]);

        $results = $this->service->generateOccurrences(
            $event,
            '2026-12-28',
            '2027-01-18'
        );

        $this->assertSame([
            '2026-12-28 09:00:00',
            '2027-01-11 09:00:00',
        ], array_column($results, 'start_at'));
    }

    public function test_it_generates_monthly_occurrences(): void
    {
        $event = $this->createEvent([
            'start_at' => '2027-01-15 09:00:00',
            'end_at' => '2027-01-15 10:00:00',
            'recurrence_frequency' => 'monthly',
        ]);

        $results = $this->service->generateOccurrences(
            $event,
            '2027-01-01',
            '2027-04-30'
        );

        $this->assertSame([
            '2027-01-15 09:00:00',
            '2027-02-15 09:00:00',
            '2027-03-15 09:00:00',
            '2027-04-15 09:00:00',
        ], array_column($results, 'start_at'));
    }

    public function test_it_respects_recurrence_end_date(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
            'recurrence_until' => '2026-12-30',
        ]);

        $results = $this->service->generateOccurrences(
            $event,
            '2026-12-28',
            '2027-01-03'
        );

        $this->assertSame([
            '2026-12-28 09:00:00',
            '2026-12-29 09:00:00',
            '2026-12-30 09:00:00',
        ], array_column($results, 'start_at'));
    }

    public function test_it_applies_cancelled_occurrence_exception(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $event->eventOccurrences()->create([
            'original_start_at' => '2026-12-29 09:00:00',
            'is_cancelled' => true,
        ]);

        $results = $this->service->generateOccurrences(
            $event,
            '2026-12-28',
            '2026-12-30'
        );

        $this->assertCount(2, $results);

        $this->assertSame([
            '2026-12-28 09:00:00',
            '2026-12-30 09:00:00',
        ], array_column($results, 'start_at'));
    }

    public function test_it_applies_occurrence_overrides(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $event->eventOccurrences()->create([
            'original_start_at' => '2026-12-29 09:00:00',
            'override_start_at' => '2026-12-29 11:00:00',
            'override_end_at' => '2026-12-29 12:00:00',
            'override_title' => 'Updated Event',
            'override_description' => 'Updated description',
            'is_cancelled' => false,
        ]);

        $results = $this->service->generateOccurrences(
            $event,
            '2026-12-29',
            '2026-12-29'
        );

        $this->assertCount(1, $results);
        $this->assertSame('Updated Event', $results[0]['title']);
        $this->assertSame('2026-12-29 11:00:00', $results[0]['start_at']);
        $this->assertSame('2026-12-29 12:00:00', $results[0]['end_at']);
    }

    public function test_it_only_generates_occurrences_inside_requested_range(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $results = $this->service->generateOccurrences(
            $event,
            '2026-12-29',
            '2026-12-30'
        );

        $this->assertSame([
            '2026-12-29 09:00:00',
            '2026-12-30 09:00:00',
        ], array_column($results, 'start_at'));
    }

    // --------------------------------------------------
    // UPDATE ONE OCCURRENCE
    // --------------------------------------------------

    public function test_it_updates_only_the_selected_occurrence(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $this->service->updateThisOccurrence(
            $event,
            '2026-12-29 09:00:00',
            [
                'title' => 'Changed Meeting',
                'start_at' => '2026-12-29 11:00:00',
                'end_at' => '2026-12-29 12:00:00',
            ]
        );

        $results = $this->service->generateOccurrences(
            $event->fresh(),
            '2026-12-28',
            '2026-12-30'
        );

        $this->assertCount(3, $results);
        $this->assertSame('Test Event', $results[0]['title']);
        $this->assertSame('Changed Meeting', $results[1]['title']);
        $this->assertSame('2026-12-29 11:00:00', $results[1]['start_at']);
        $this->assertSame('Test Event', $results[2]['title']);
    }

    // --------------------------------------------------
    // UPDATE THIS AND FUTURE OCCURRENCES
    // --------------------------------------------------

    public function test_it_splits_a_recurring_series_when_updating_this_and_future(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $newEvent = $this->service->updateThisAndFutureOccurrences(
            $event,
            '2026-12-30 09:00:00',
            [
                'title' => 'New Series',
            ]
        );

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'recurrence_until' => '2026-12-29 00:00:00',
        ]);

        $this->assertDatabaseHas('events', [
            'id' => $newEvent->id,
            'title' => 'New Series',
            'start_at' => '2026-12-30 09:00:00',
        ]);

        $oldOccurrences = $this->service->generateOccurrences(
            $event->fresh(),
            '2026-12-28',
            '2027-01-02'
        );

        $newOccurrences = $this->service->generateOccurrences(
            $newEvent->fresh(),
            '2026-12-28',
            '2027-01-02'
        );

        $this->assertSame([
            '2026-12-28 09:00:00',
            '2026-12-29 09:00:00',
        ], array_column($oldOccurrences, 'start_at'));

        $this->assertContains(
            '2026-12-30 09:00:00',
            array_column($newOccurrences, 'start_at')
        );
    }

    public function test_it_can_update_this_and_future_when_selected_occurrence_is_first(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $newEvent = $this->service->updateThisAndFutureOccurrences(
            $event,
            '2026-12-28 09:00:00',
            [
                'title' => 'Completely New Series',
            ]
        );

        $this->assertDatabaseMissing('events', [
            'id' => $event->id,
        ]);

        $this->assertDatabaseHas('events', [
            'id' => $newEvent->id,
            'title' => 'Completely New Series',
        ]);

        $results = $this->service->generateOccurrences(
            $newEvent->fresh(),
            '2026-12-28',
            '2026-12-30'
        );

        $this->assertCount(3, $results);
    }

    // --------------------------------------------------
    // UPDATE ALL OCCURRENCES
    // --------------------------------------------------

    public function test_it_updates_the_entire_recurring_series(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $updatedEvent = $this->service->updateAllOccurrences(
            $event,
            [
                'title' => 'Updated Entire Series',
            ]
        );

        $this->assertSame(
            'Updated Entire Series',
            $updatedEvent->title
        );

        $results = $this->service->generateOccurrences(
            $updatedEvent,
            '2026-12-28',
            '2026-12-30'
        );

        foreach ($results as $result) {
            $this->assertSame(
                'Updated Entire Series',
                $result['title']
            );
        }
    }

    // --------------------------------------------------
    // DELETE ONE OCCURRENCE
    // --------------------------------------------------

    public function test_it_cancels_only_the_selected_occurrence(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $this->service->deleteThisOccurrence(
            $event,
            '2026-12-29 09:00:00'
        );

        $results = $this->service->generateOccurrences(
            $event->fresh(),
            '2026-12-28',
            '2026-12-30'
        );

        $this->assertSame([
            '2026-12-28 09:00:00',
            '2026-12-30 09:00:00',
        ], array_column($results, 'start_at'));

        $this->assertDatabaseHas('event_occurrences', [
            'event_id' => $event->id,
            'is_cancelled' => true,
        ]);
    }

    // --------------------------------------------------
    // DELETE THIS AND FUTURE OCCURRENCES
    // --------------------------------------------------

    public function test_it_deletes_this_and_future_occurrences(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $event->eventOccurrences()->create([
            'original_start_at' => '2026-12-30 09:00:00',
            'is_cancelled' => true,
        ]);

        $this->service->deleteThisAndFutureOccurrences(
            $event,
            '2026-12-30 09:00:00'
        );

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'recurrence_until' => '2026-12-29 00:00:00',
        ]);

        $results = $this->service->generateOccurrences(
            $event->fresh(),
            '2026-12-28',
            '2027-01-02'
        );

        $this->assertSame([
            '2026-12-28 09:00:00',
            '2026-12-29 09:00:00',
        ], array_column($results, 'start_at'));

        $this->assertDatabaseMissing('event_occurrences', [
            'event_id' => $event->id,
            'original_start_at' => '2026-12-30 09:00:00',
        ]);
    }

    public function test_it_deletes_the_entire_series_when_selected_occurrence_is_first(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $this->service->deleteThisAndFutureOccurrences(
            $event,
            '2026-12-28 09:00:00'
        );

        $this->assertDatabaseMissing('events', [
            'id' => $event->id,
        ]);
    }

    // --------------------------------------------------
    // DELETE ALL OCCURRENCES
    // --------------------------------------------------

    public function test_it_deletes_the_entire_event_series(): void
    {
        $event = $this->createEvent([
            'recurrence_frequency' => 'daily',
        ]);

        $event->eventOccurrences()->create([
            'original_start_at' => '2026-12-29 09:00:00',
            'is_cancelled' => true,
        ]);

        $this->service->deleteAllOccurrences($event);

        $this->assertDatabaseMissing('events', [
            'id' => $event->id,
        ]);
    }
}
