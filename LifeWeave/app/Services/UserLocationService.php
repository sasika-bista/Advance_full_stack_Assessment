<?php

namespace App\Services;

use App\Models\Location;
use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Support\Facades\DB;

class UserLocationService
{
    public function saveLocation(User $user, array $data): UserLocation
    {
        $userLocation = $user->userLocations()->create([
            'location_id' => $data['location_id'],
            'label' => $data['label'],
        ]);

        return $userLocation->load('location');
    }

    public function updateLabel(
        UserLocation $userLocation,
        string $label
    ): UserLocation {
        $userLocation->update([
            'label' => $label,
        ]);

        return $userLocation->fresh('location');
    }

    public function removeLocation(UserLocation $userLocation): bool
    {
        return DB::transaction(function () use ($userLocation) {
            // Lock the physical location while checking its associations.
            $location = Location::query()
                ->lockForUpdate()
                ->findOrFail($userLocation->location_id);

            // Remove only this user's association.
            $userLocation->delete();

            // Delete the physical location only when nobody else uses it.
            if (! $location->userLocations()->exists()) {
                $location->delete();
            }

            return true;
        });
    }
}
