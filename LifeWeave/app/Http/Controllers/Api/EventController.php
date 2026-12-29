<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $events = $request->user()
            ->events()
            ->with('userLocation.location')
            ->withCount('eventOccurrences')
            ->orderBy('start_at')
            ->get();

        return response()->json([
            'events' => $events,
        ]);
    }

    public function store(StoreEventRequest $request)
    {
        $event = $request->user()
            ->events()
            ->create($request->validated());

        return response()->json([
            'message' => 'Event created successfully.',
            'event' => $event->load('userLocation.location'),
        ], 201);
    }

    public function show(Request $request, Event $event)
    {
        abort_unless(
            $event->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'event' => $event
                ->load([
                    'userLocation.location',
                    'eventOccurrences',
                ]),
        ]);
    }

    public function update(
        UpdateEventRequest $request,
        Event $event
    ) {
        abort_unless(
            $event->user_id === $request->user()->id,
            404
        );

        $event->update($request->validated());

        return response()->json([
            'message' => 'Event updated successfully.',
            'event' => $event->load('userLocation.location'),
        ]);
    }

    public function destroy(Request $request, Event $event)
    {
        abort_unless(
            $event->user_id === $request->user()->id,
            404
        );

        $event->delete();

        return response()->json([
            'message' => 'Event and its occurrence exceptions deleted successfully.',
        ]);
    }
}
