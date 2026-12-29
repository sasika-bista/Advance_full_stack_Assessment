<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tasks = $request->user()
            ->tasks()
            ->with([
                'category',
                'goal',
                'project',
                'milestone',
            ])
            ->withCount('reminders')
            ->latest()
            ->get();

        return response()->json([
            'tasks' => $tasks,
        ]);
    }

    public function store(StoreTaskRequest $request)
    {
        $task = $request->user()
            ->tasks()
            ->create($request->validated());

        return response()->json([
            'message' => 'Task created successfully.',
            'task' => $task->load([
                'category',
                'goal',
                'project',
                'milestone',
            ]),
        ], 201);
    }

    public function show(Request $request, Task $task)
    {
        abort_unless(
            $task->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'task' => $task
                ->load([
                    'category',
                    'goal',
                    'project',
                    'milestone',
                    'reminders',
                ]),
        ]);
    }

    public function update(
        UpdateTaskRequest $request,
        Task $task
    ) {
        abort_unless(
            $task->user_id === $request->user()->id,
            404
        );

        $task->update($request->validated());

        return response()->json([
            'message' => 'Task updated successfully.',
            'task' => $task->load([
                'category',
                'goal',
                'project',
                'milestone',
            ]),
        ]);
    }

    public function destroy(Request $request, Task $task)
    {
        abort_unless(
            $task->user_id === $request->user()->id,
            404
        );

        $task->delete();

        return response()->json([
            'message' => 'Task and its reminders deleted successfully.',
        ]);
    }
}
