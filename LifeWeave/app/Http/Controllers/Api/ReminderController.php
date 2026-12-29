<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReminderRequest;
use App\Http\Requests\UpdateReminderRequest;
use App\Models\Reminder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReminderController extends Controller
{
    public function index(Request $request)
    {
        $reminders = Reminder::whereHas('task', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->with(['task', 'userLocation.location'])
            ->latest()
            ->get();

        return response()->json([
            'reminders' => $reminders,
        ]);
    }

    public function store(StoreReminderRequest $request)
    {
        $validated = $request->validated();

        $task = $request->user()
            ->tasks()
            ->findOrFail($validated['task_id']);

        // Time reminders require a task due date.
        if (
            $validated['type'] === 'time' &&
            ! $task->due_date
        ) {
            throw ValidationException::withMessages([
                'task_id' => 'Time reminders require a task with a due date.',
            ]);
        }

        $reminder = $task->reminders()->create([
            'type' => $validated['type'],
            'trigger_mode' => $validated['trigger_mode'] ?? null,
            'trigger_at' => $validated['trigger_at'] ?? null,
            'offset_minutes' => $validated['offset_minutes'] ?? null,
            'user_location_id' => $validated['user_location_id'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Reminder created successfully.',
            'reminder' => $reminder->load([
                'task',
                'userLocation.location',
            ]),
        ], 201);
    }

    public function show(Request $request, Reminder $reminder)
    {
        abort_unless(
            $reminder->task->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'reminder' => $reminder->load([
                'task',
                'userLocation.location',
            ]),
        ]);
    }

    public function update(
        UpdateReminderRequest $request,
        Reminder $reminder
    ) {
        abort_unless(
            $reminder->task->user_id === $request->user()->id,
            404
        );

        $reminder->update($request->validated());

        return response()->json([
            'message' => 'Reminder status updated successfully.',
            'reminder' => $reminder->fresh()->load([
                'task',
                'userLocation.location',
            ]),
        ]);
    }

    public function destroy(Request $request, Reminder $reminder)
    {
        abort_unless(
            $reminder->task->user_id === $request->user()->id,
            404
        );

        $reminder->delete();

        return response()->json([
            'message' => 'Reminder deleted successfully.',
        ]);
    }
}
