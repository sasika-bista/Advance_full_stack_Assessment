<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\Location;
use App\Services\LocationService;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(
        private LocationService $locationService
    ) {}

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
        $result = $this->locationService->createLocation(
            $request->user(),
            $request->validated()
        );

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

        $userLocation = $this->locationService->updateLabel(
            $userLocation,
            $request->validated()['label']
        );

        return response()->json([
            'message' => 'Location label updated successfully.',
            'location' => $location,
            'user_location' => $userLocation,
        ]);
    }

    public function destroy(Request $request, Location $location)
    {
        $userLocation = $request->user()
            ->userLocations()
            ->where('location_id', $location->id)
            ->first();

        abort_unless($userLocation, 404);

        $this->locationService->removeLocation($userLocation);

        return response()->json([
            'message' => 'Saved location removed successfully.',
        ]);
    }
}
