<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $locations = $request->user()
            ->locations()
            ->withPivot(['id', 'label'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'locations' => $locations,
        ]);
    }

    public function store(StoreLocationRequest $request)
    {
        $validated = $request->validated();

        $result = DB::transaction(function () use ($request, $validated) {
            $location = Location::create([
                'name' => $validated['name'],
                'address' => $validated['address'],
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
            ]);

            $userLocation = $request->user()
                ->userLocations()
                ->create([
                    'location_id' => $location->id,
                    'label' => $validated['label'],
                ]);

            return [
                'location' => $location,
                'user_location' => $userLocation,
            ];
        });

        return response()->json([
            'message' => 'Location saved successfully.',
            'location' => $result['location'],
            'user_location' => $result['user_location'],
        ], 201);
    }

    public function show(Request $request, Location $location)
    {
        $userLocation = $request->user()
            ->userLocations()
            ->where('location_id', $location->id)
            ->with('location')
            ->first();

        abort_unless($userLocation, 404);

        return response()->json([
            'location' => $userLocation->location,
            'user_location' => $userLocation,
        ]);
    }


    public function update(
        UpdateLocationRequest $request,
        Location $location
    ) {
        $userLocation = $request->user()
            ->userLocations()
            ->where('location_id', $location->id)
            ->first();

        abort_unless($userLocation, 404);

        $validated = $request->validated();

        $userLocation->update([
            'label' => $validated['label'],
        ]);

        return response()->json([
            'message' => 'Location label updated successfully.',
            'location' => $location,
            'user_location' => $userLocation->fresh(),
        ]);
    }


    public function destroy(Request $request, Location $location)
    {
        $userLocation = $request->user()
            ->userLocations()
            ->where('location_id', $location->id)
            ->first();

        abort_unless($userLocation, 404);

        DB::transaction(function () use ($userLocation, $location) {
            // Delete this user's association.
            // Related location reminders are deleted through the FK.
            $userLocation->delete();

            // Delete the physical location only if nobody else uses it.
            if (! $location->userLocations()->exists()) {
                $location->delete();
            }
        });

        return response()->json([
            'message' => 'Saved location removed successfully.',
        ]);
    }
}
