<?php

namespace Tests\Unit;

use App\Models\Location;
use App\Models\User;
use App\Models\UserLocation;
use App\Services\LocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationServiceTest extends TestCase
{
    use RefreshDatabase;

    private LocationService $locationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->locationService = app(LocationService::class);
    }

    private function createUserLocation(
        User $user,
        Location $location,
        string $label = 'Home'
    ): UserLocation {
        return $user->userLocations()->create([
            'location_id' => $location->id,
            'label' => $label,
        ]);
    }

    public function test_it_creates_a_location_and_saves_it_for_the_user(): void
    {
        $user = User::factory()->create();

        $result = $this->locationService->createLocation($user, [
            'name' => 'Kathmandu University',
            'address' => 'Dhulikhel, Kavrepalanchok',
            'latitude' => 27.6194,
            'longitude' => 85.5380,
            'label' => 'University',
        ]);

        $this->assertInstanceOf(Location::class, $result['location']);
        $this->assertInstanceOf(UserLocation::class, $result['user_location']);

        $this->assertDatabaseHas('locations', [
            'id' => $result['location']->id,
            'name' => 'Kathmandu University',
            'address' => 'Dhulikhel, Kavrepalanchok',
        ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $user->id,
            'location_id' => $result['location']->id,
            'label' => 'University',
        ]);
    }

    public function test_it_creates_a_location_without_coordinates(): void
    {
        $user = User::factory()->create();

        $result = $this->locationService->createLocation($user, [
            'name' => 'Local Library',
            'address' => 'Kathmandu, Nepal',
            'label' => 'Study Place',
        ]);

        $this->assertDatabaseHas('locations', [
            'id' => $result['location']->id,
            'latitude' => null,
            'longitude' => null,
        ]);
    }

    public function test_it_updates_the_users_personal_location_label(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create([
            'name' => 'My Home',
        ]);

        $userLocation = $this->createUserLocation(
            $user,
            $location,
            'Home'
        );

        $updated = $this->locationService->updateLabel(
            $userLocation,
            'Workplace'
        );

        $this->assertEquals('Workplace', $updated->label);

        $this->assertDatabaseHas('user_locations', [
            'id' => $userLocation->id,
            'label' => 'Workplace',
        ]);

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'name' => 'My Home',
        ]);
    }

    public function test_updating_one_users_label_does_not_change_another_users_label(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $location = Location::factory()->create();

        $userLocation = $this->createUserLocation(
            $user,
            $location,
            'Home'
        );

        $this->createUserLocation(
            $anotherUser,
            $location,
            'Workplace'
        );

        $this->locationService->updateLabel(
            $userLocation,
            'Gym'
        );

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $user->id,
            'location_id' => $location->id,
            'label' => 'Gym',
        ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $anotherUser->id,
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);
    }

    public function test_it_removes_the_users_location_association(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $userLocation = $this->createUserLocation(
            $user,
            $location
        );

        $result = $this->locationService->removeLocation($userLocation);

        $this->assertTrue($result);

        $this->assertDatabaseMissing('user_locations', [
            'id' => $userLocation->id,
        ]);
    }

    public function test_it_keeps_physical_location_when_another_user_uses_it(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $location = Location::factory()->create();

        $userLocation = $this->createUserLocation(
            $user,
            $location,
            'Home'
        );

        $this->createUserLocation(
            $anotherUser,
            $location,
            'Workplace'
        );

        $this->locationService->removeLocation($userLocation);

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
        ]);

        $this->assertDatabaseHas('user_locations', [
            'user_id' => $anotherUser->id,
            'location_id' => $location->id,
            'label' => 'Workplace',
        ]);
    }

    public function test_it_deletes_physical_location_when_no_users_remain(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $userLocation = $this->createUserLocation(
            $user,
            $location
        );

        $this->locationService->removeLocation($userLocation);

        $this->assertDatabaseMissing('user_locations', [
            'location_id' => $location->id,
        ]);

        $this->assertDatabaseMissing('locations', [
            'id' => $location->id,
        ]);
    }

    public function test_remove_location_returns_true_after_successful_deletion(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $userLocation = $this->createUserLocation(
            $user,
            $location
        );

        $result = $this->locationService->removeLocation($userLocation);

        $this->assertTrue($result);
    }
}
