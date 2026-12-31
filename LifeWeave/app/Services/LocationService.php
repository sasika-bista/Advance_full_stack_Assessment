<?php

namespace App\Services;

use App\Models\Location;
use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Support\Facades\DB;

class LocationService
{
    /**
     * Create a physical location and save it
     * to the user's personal locations.
     */
    public function createLocation(User $user, array $data): array
    {
        return DB::transaction(function () use ($user, $data) {
            $location = Location::create([
                'name' => $data['name'],
                'address' => $data['address'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ]);

            $userLocation = $user->userLocations()->create([
                'location_id' => $location->id,
                'label' => $data['label'],
            ]);

            return [
                'location' => $location,
                'user_location' => $userLocation,
            ];
        });
    }

    /**
     * Update only the user's personal label.
     */
    public function updateLabel(
        UserLocation $userLocation,
        string $label
    ): UserLocation {
        $userLocation->update([
            'label' => $label,
        ]);

        return $userLocation->fresh('location');
    }

    /**
     * Remove the user's saved location.
     * Delete the physical location only when
     * no other user is using it.
     */
    public function removeLocation(UserLocation $userLocation): bool
    {
        return DB::transaction(function () use ($userLocation) {
            $location = Location::query()
                ->lockForUpdate()
                ->findOrFail($userLocation->location_id);

            $userLocation->delete();

            if (! $location->userLocations()->exists()) {
                $location->delete();
            }

            return true;
        });
    }
}
