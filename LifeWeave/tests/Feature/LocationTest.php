<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_retrieve_their_own_locations(): void
    {
        $user = User::factory()->create();

        $location = Location::factory()->create();

        $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/locations');

        $response->assertOk()
            ->assertJsonCount(1, 'locations')
            ->assertJsonFragment([
                'name' => $location->name,
                'label' => 'Home',
            ]);
    }

    public function test_user_cannot_retrieve_another_users_locations(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $location = Location::factory()->create();

        $anotherUser->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/locations');

        $response->assertOk()
            ->assertJsonCount(0, 'locations');
    }

    public function test_user_can_create_a_location(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/locations', [
                'name' => 'Kathmandu University',
                'address' => 'Dhulikhel, Kavrepalanchok',
                'latitude' => 27.6194,
                'longitude' => 85.5380,
                'label' => 'University',
            ]);

        $response->assertCreated()
            ->assertJsonFragment([
                'name' => 'Kathmandu University',
                'label' => 'University',
            ]);

        $this->assertDatabaseHas('locations', [
            'name' => 'Kathmandu University',
            'address' => 'Dhulikhel, Kavrepalanchok',
        ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $user->id,
            'label' => 'University',
        ]);
    }

    public function test_user_can_create_a_location_without_coordinates(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/locations', [
                'name' => 'Local Library',
                'address' => 'Kathmandu, Nepal',
                'label' => 'Study Place',
            ]);

        $response->assertCreated();

        $this->assertDatabaseHas('locations', [
            'name' => 'Local Library',
            'latitude' => null,
            'longitude' => null,
        ]);
    }

    public function test_user_can_view_their_own_location(): void
    {
        $user = User::factory()->create();

        $location = Location::factory()->create([
            'name' => 'My Home',
        ]);

        $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/locations/{$location->id}");

        $response->assertOk()
            ->assertJsonFragment([
                'name' => 'My Home',
                'label' => 'Home',
            ]);
    }

    public function test_user_cannot_view_another_users_location(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $location = Location::factory()->create();

        $anotherUser->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/locations/{$location->id}");

        $response->assertNotFound();
    }

    public function test_user_can_update_their_personal_location_label(): void
    {
        $user = User::factory()->create();

        $location = Location::factory()->create([
            'name' => 'Original Location',
        ]);

        $userLocation = $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/locations/{$location->id}", [
                'label' => 'Workplace',
            ]);

        $response->assertOk()
            ->assertJsonFragment([
                'label' => 'Workplace',
            ]);

        $this->assertDatabaseHas('user_locations', [
            'id' => $userLocation->id,
            'label' => 'Workplace',
        ]);

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'name' => 'Original Location',
        ]);
    }

    public function test_updating_location_label_does_not_change_another_users_label(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $location = Location::factory()->create();

        $userLocation = $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $anotherUser->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/locations/{$location->id}", [
                'label' => 'Gym',
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('user_locations', [
            'id' => $userLocation->id,
            'label' => 'Gym',
        ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $anotherUser->id,
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);
    }

    public function test_user_can_remove_their_saved_location_without_deleting_shared_location(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $location = Location::factory()->create();

        $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $anotherUser->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/locations/{$location->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('user_locations', [
            'user_id' => $user->id,
            'location_id' => $location->id,
        ]);

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
        ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $anotherUser->id,
            'location_id' => $location->id,
        ]);
    }

    public function test_physical_location_is_deleted_when_no_users_remain(): void
    {
        $user = User::factory()->create();

        $location = Location::factory()->create();

        $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/locations/{$location->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('user_locations', [
            'location_id' => $location->id,
        ]);

        $this->assertDatabaseMissing('locations', [
            'id' => $location->id,
        ]);
    }

    public function test_location_name_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/locations', [
                'address' => 'Kathmandu, Nepal',
                'label' => 'Home',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_location_address_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/locations', [
                'name' => 'My Home',
                'label' => 'Home',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('address');
    }

    public function test_location_label_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/locations', [
                'name' => 'My Home',
                'address' => 'Kathmandu, Nepal',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('label');
    }

    public function test_invalid_latitude_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/locations', [
                'name' => 'My Home',
                'address' => 'Kathmandu, Nepal',
                'latitude' => 100,
                'longitude' => 85,
                'label' => 'Home',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('latitude');
    }

    public function test_invalid_longitude_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/locations', [
                'name' => 'My Home',
                'address' => 'Kathmandu, Nepal',
                'latitude' => 27,
                'longitude' => 200,
                'label' => 'Home',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('longitude');
    }

    public function test_unauthenticated_user_cannot_access_locations(): void
    {
        $response = $this->getJson('/api/locations');

        $response->assertUnauthorized();
    }
}
