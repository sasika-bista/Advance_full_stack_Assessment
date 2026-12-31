<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReminderRequest;
use App\Http\Requests\UpdateReminderRequest;
use App\Models\Reminder;
use App\Services\ReminderService;
use Illuminate\Http\Request;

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

    public function store(
        StoreReminderRequest $request,
        ReminderService $reminderService
    ) {
        $validated = $request->validated();

        $task = $request->user()
            ->tasks()
            ->findOrFail($validated['task_id']);

        $reminder = $reminderService->createReminder(
            $task,
            $validated
        );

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
        Reminder $reminder,
        ReminderService $reminderService
    ) {
        abort_unless(
            $reminder->task->user_id === $request->user()->id,
            404
        );

        $updatedReminder = $reminderService->updateReminder(
            $reminder,
            $request->validated()
        );

        return response()->json([
            'message' => 'Reminder status updated successfully.',
            'reminder' => $updatedReminder->load([
                'task',
                'userLocation.location',
            ]),
        ]);
    }

    public function destroy(
        Request $request,
        Reminder $reminder,
        ReminderService $reminderService
    ) {
        abort_unless(
            $reminder->task->user_id === $request->user()->id,
            404
        );

        $reminderService->deleteReminder($reminder);

        return response()->json([
            'message' => 'Reminder deleted successfully.',
        ]);
    }
}
