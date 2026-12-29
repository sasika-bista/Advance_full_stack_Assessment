<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_retrieve_their_saved_locations(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/user-locations');

        $response->assertOk()
            ->assertJsonCount(1, 'user_locations')
            ->assertJsonFragment([
                'label' => 'Home',
                'name' => $location->name,
            ]);
    }

    public function test_user_cannot_retrieve_another_users_saved_locations(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        $location = Location::factory()->create();

        $anotherUser->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/user-locations');

        $response->assertOk()
            ->assertJsonCount(0, 'user_locations');
    }

    public function test_user_can_save_an_existing_location(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/user-locations', [
                'location_id' => $location->id,
                'label' => 'Gym',
            ]);

        $response->assertCreated()
            ->assertJsonFragment([
                'label' => 'Gym',
            ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $user->id,
            'location_id' => $location->id,
            'label' => 'Gym',
        ]);
    }

    public function test_user_can_save_a_location_already_used_by_another_user(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        $location = Location::factory()->create();

        $anotherUser->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/user-locations', [
                'location_id' => $location->id,
                'label' => 'Workplace',
            ]);

        $response->assertCreated();

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $user->id,
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $anotherUser->id,
            'location_id' => $location->id,
            'label' => 'Home',
        ]);
    }

    public function test_user_cannot_save_the_same_location_twice(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/user-locations', [
                'location_id' => $location->id,
                'label' => 'Workplace',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('location_id');
    }

    public function test_user_cannot_save_a_nonexistent_location(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/user-locations', [
                'location_id' => 99999,
                'label' => 'Home',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('location_id');
    }

    public function test_user_can_view_their_own_saved_location(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $userLocation = $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/user-locations/{$userLocation->id}");

        $response->assertOk()
            ->assertJsonFragment([
                'label' => 'Home',
            ]);
    }

    public function test_user_cannot_view_another_users_saved_location(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        $location = Location::factory()->create();

        $userLocation = $anotherUser->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/user-locations/{$userLocation->id}");

        $response->assertNotFound();
    }

    public function test_user_can_update_their_saved_location_label(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $userLocation = $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/user-locations/{$userLocation->id}", [
                'label' => 'Gym',
            ]);

        $response->assertOk()
            ->assertJsonFragment([
                'label' => 'Gym',
            ]);

        $this->assertDatabaseHas('user_locations', [
            'id' => $userLocation->id,
            'label' => 'Gym',
        ]);
    }

    public function test_user_cannot_update_another_users_saved_location(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        $location = Location::factory()->create();

        $userLocation = $anotherUser->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/user-locations/{$userLocation->id}", [
                'label' => 'Gym',
            ]);

        $response->assertNotFound();
    }

    public function test_user_can_remove_their_saved_location(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $userLocation = $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/user-locations/{$userLocation->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('user_locations', [
            'id' => $userLocation->id,
        ]);

        $this->assertDatabaseMissing('locations', [
            'id' => $location->id,
        ]);
    }

    public function test_removing_location_does_not_delete_it_for_other_users(): void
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
            ->deleteJson("/api/user-locations/{$userLocation->id}");

        $response->assertOk();

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
        ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $anotherUser->id,
            'location_id' => $location->id,
        ]);
    }

    public function test_location_id_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/user-locations', [
                'label' => 'Home',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('location_id');
    }

    public function test_label_is_required_when_saving_location(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/user-locations', [
                'location_id' => $location->id,
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('label');
    }

    public function test_label_is_required_when_updating_location(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $userLocation = $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/user-locations/{$userLocation->id}", []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('label');
    }

    public function test_unauthenticated_user_cannot_access_user_locations(): void
    {
        $response = $this->getJson('/api/user-locations');

        $response->assertUnauthorized();
    }
}
