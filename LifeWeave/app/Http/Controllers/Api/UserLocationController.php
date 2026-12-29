<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserLocationRequest;
use App\Http\Requests\UpdateUserLocationRequest;
use App\Models\UserLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserLocationController extends Controller
{
    public function index(Request $request)
    {
        $userLocations = $request->user()
            ->userLocations()
            ->with('location')
            ->latest()
            ->get();

        return response()->json([
            'user_locations' => $userLocations,
        ]);
    }

    public function store(StoreUserLocationRequest $request)
    {
        $userLocation = $request->user()
            ->userLocations()
            ->create($request->validated());

        return response()->json([
            'message' => 'Location saved to your account successfully.',
            'user_location' => $userLocation->load('location'),
        ], 201);
    }

    public function show(Request $request, UserLocation $userLocation)
    {
        abort_unless(
            $userLocation->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'user_location' => $userLocation->load('location'),
        ]);
    }

    public function update(
        UpdateUserLocationRequest $request,
        UserLocation $userLocation
    ) {
        abort_unless(
            $userLocation->user_id === $request->user()->id,
            404
        );

        $userLocation->update($request->validated());

        return response()->json([
            'message' => 'Saved location label updated successfully.',
            'user_location' => $userLocation->load('location'),
        ]);
    }

    public function destroy(Request $request, UserLocation $userLocation)
    {
        abort_unless(
            $userLocation->user_id === $request->user()->id,
            404
        );

        DB::transaction(function () use ($userLocation) {
            $location = $userLocation->location;

            // Remove this user's association.
            $userLocation->delete();

            // Delete the physical location only when nobody else uses it.
            if (! $location->userLocations()->exists()) {
                $location->delete();
            }
        });

        return response()->json([
            'message' => 'Saved location removed successfully.',
        ]);
    }
}
