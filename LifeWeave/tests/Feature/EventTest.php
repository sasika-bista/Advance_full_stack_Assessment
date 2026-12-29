<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    private function validEventData(): array
    {
        return [
            'title' => 'University Meeting',
            'description' => 'Discuss the upcoming project.',
            'start_at' => '2027-01-10 10:00:00',
            'end_at' => '2027-01-10 11:00:00',
            'recurrence_frequency' => null,
            'recurrence_interval' => 1,
            'recurrence_days' => null,
            'recurrence_until' => null,
        ];
    }

    public function test_user_can_retrieve_their_own_events(): void
    {
        $user = User::factory()->create();

        Event::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->getJson('/api/events')
            ->assertOk()
            ->assertJsonCount(3, 'events');
    }

    public function test_user_cannot_retrieve_another_users_events(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        Event::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $this->actingAs($user)
            ->getJson('/api/events')
            ->assertOk()
            ->assertJsonCount(0, 'events');
    }

    public function test_user_can_create_an_event(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/events', $this->validEventData())
            ->assertCreated()
            ->assertJsonPath('event.title', 'University Meeting');

        $this->assertDatabaseHas('events', [
            'user_id' => $user->id,
            'title' => 'University Meeting',
        ]);
    }

    public function test_event_is_created_under_authenticated_user(): void
    {
        $user = User::factory()->create();

        $data = $this->validEventData();
        $data['user_id'] = User::factory()->create()->id;

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertCreated();

        $this->assertDatabaseHas('events', [
            'user_id' => $user->id,
            'title' => 'University Meeting',
        ]);
    }

    public function test_user_can_create_event_with_their_saved_location(): void
    {
        $user = User::factory()->create();

        $location = Location::factory()->create();

        $userLocation = $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $data = $this->validEventData();
        $data['user_location_id'] = $userLocation->id;

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertCreated();

        $this->assertDatabaseHas('events', [
            'user_id' => $user->id,
            'user_location_id' => $userLocation->id,
        ]);
    }

    public function test_user_cannot_attach_another_users_saved_location(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $location = Location::factory()->create();

        $userLocation = $anotherUser->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $data = $this->validEventData();
        $data['user_location_id'] = $userLocation->id;

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_location_id');
    }

    public function test_user_can_retrieve_their_own_event(): void
    {
        $user = User::factory()->create();

        $event = Event::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->getJson("/api/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('event.id', $event->id);
    }

    public function test_user_cannot_retrieve_another_users_event(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $event = Event::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $this->actingAs($user)
            ->getJson("/api/events/{$event->id}")
            ->assertNotFound();
    }

    public function test_user_can_update_their_own_event(): void
    {
        $user = User::factory()->create();

        $event = Event::factory()->create([
            'user_id' => $user->id,
        ]);

        $data = $this->validEventData();
        $data['title'] = 'Updated University Meeting';

        $this->actingAs($user)
            ->putJson("/api/events/{$event->id}", $data)
            ->assertOk()
            ->assertJsonPath('event.title', 'Updated University Meeting');

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Updated University Meeting',
        ]);
    }

    public function test_user_cannot_update_another_users_event(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $event = Event::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $this->actingAs($user)
            ->putJson("/api/events/{$event->id}", $this->validEventData())
            ->assertNotFound();
    }

    public function test_user_can_delete_their_own_event(): void
    {
        $user = User::factory()->create();

        $event = Event::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/events/{$event->id}")
            ->assertOk();

        $this->assertDatabaseMissing('events', [
            'id' => $event->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_event(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $event = Event::factory()->create([
            'user_id' => $anotherUser->id,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/events/{$event->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
        ]);
    }

    public function test_event_title_is_required(): void
    {
        $user = User::factory()->create();

        $data = $this->validEventData();
        unset($data['title']);

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_event_start_time_is_required(): void
    {
        $user = User::factory()->create();

        $data = $this->validEventData();
        unset($data['start_at']);

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_at');
    }

    public function test_event_end_time_must_be_after_start_time(): void
    {
        $user = User::factory()->create();

        $data = $this->validEventData();
        $data['end_at'] = '2027-01-10 09:00:00';

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_at');
    }

    public function test_invalid_recurrence_frequency_is_rejected(): void
    {
        $user = User::factory()->create();

        $data = $this->validEventData();
        $data['recurrence_frequency'] = 'yearly';

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('recurrence_frequency');
    }

    public function test_weekly_recurrence_requires_days(): void
    {
        $user = User::factory()->create();

        $data = $this->validEventData();
        $data['recurrence_frequency'] = 'weekly';

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('recurrence_days');
    }

    public function test_invalid_recurrence_day_is_rejected(): void
    {
        $user = User::factory()->create();

        $data = $this->validEventData();
        $data['recurrence_frequency'] = 'weekly';
        $data['recurrence_days'] = ['monday', 'funday'];

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('recurrence_days.1');
    }

    public function test_duplicate_recurrence_days_are_rejected(): void
    {
        $user = User::factory()->create();

        $data = $this->validEventData();
        $data['recurrence_frequency'] = 'weekly';
        $data['recurrence_days'] = ['monday', 'monday'];

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('recurrence_days.1');
    }

    public function test_recurrence_interval_must_be_at_least_one(): void
    {
        $user = User::factory()->create();

        $data = $this->validEventData();
        $data['recurrence_interval'] = 0;

        $this->actingAs($user)
            ->postJson('/api/events', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('recurrence_interval');
    }

    public function test_unauthenticated_user_cannot_access_events(): void
    {
        $this->getJson('/api/events')
            ->assertUnauthorized();
    }
}
