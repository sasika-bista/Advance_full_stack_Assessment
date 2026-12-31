<?php

namespace Tests\Unit;

use App\Models\Location;
use App\Models\User;
use App\Models\UserLocation;
use App\Services\UserLocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserLocationServiceTest extends TestCase
{
    use RefreshDatabase;

    private UserLocationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(UserLocationService::class);
    }

    private function createUserLocation(
        array $overrides = []
    ): UserLocation {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        return $user->userLocations()->create(array_merge([
            'location_id' => $location->id,
            'label' => 'Home',
        ], $overrides));
    }

    public function test_it_saves_an_existing_location_for_a_user(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $userLocation = $this->service->saveLocation($user, [
            'location_id' => $location->id,
            'label' => 'Gym',
        ]);

        $this->assertDatabaseHas('user_locations', [
            'id' => $userLocation->id,
            'user_id' => $user->id,
            'location_id' => $location->id,
            'label' => 'Gym',
        ]);

        $this->assertEquals($location->id, $userLocation->location->id);
    }

    public function test_different_users_can_save_the_same_location(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $location = Location::factory()->create();

        $this->service->saveLocation($userA, [
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $this->service->saveLocation($userB, [
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);

        $this->assertDatabaseCount('user_locations', 2);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $userA->id,
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $userB->id,
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);
    }

    public function test_it_updates_a_users_location_label(): void
    {
        $userLocation = $this->createUserLocation();

        $updated = $this->service->updateLabel(
            $userLocation,
            'Gym'
        );

        $this->assertEquals('Gym', $updated->label);

        $this->assertDatabaseHas('user_locations', [
            'id' => $userLocation->id,
            'label' => 'Gym',
        ]);
    }

    public function test_it_removes_a_users_location_association(): void
    {
        $userLocation = $this->createUserLocation();

        $locationId = $userLocation->location_id;
        $userLocationId = $userLocation->id;

        $this->service->removeLocation($userLocation);

        $this->assertDatabaseMissing('user_locations', [
            'id' => $userLocationId,
        ]);

        $this->assertDatabaseMissing('locations', [
            'id' => $locationId,
        ]);
    }

    public function test_it_keeps_location_when_another_user_uses_it(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $location = Location::factory()->create();

        $userLocationA = $userA->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $userB->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);

        $this->service->removeLocation($userLocationA);

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
        ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $userB->id,
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);
    }

    public function test_it_deletes_location_after_the_last_user_removes_it(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $location = Location::factory()->create();

        $userLocationA = $userA->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Home',
        ]);

        $userLocationB = $userB->userLocations()->create([
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);

        $this->service->removeLocation($userLocationA);

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
        ]);

        $this->service->removeLocation($userLocationB);

        $this->assertDatabaseMissing('locations', [
            'id' => $location->id,
        ]);
    }

    public function test_it_returns_true_after_removing_a_location(): void
    {
        $userLocation = $this->createUserLocation();

        $result = $this->service->removeLocation($userLocation);

        $this->assertTrue($result);
    }
}
