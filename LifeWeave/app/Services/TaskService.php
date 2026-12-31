<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function createTask(User $user, array $data): Task
    {
        return $user->tasks()->create($data);
    }

    public function updateTask(Task $task, array $data): Task
    {
        $task->update($data);

        return $task->fresh();
    }

    public function completeTask(Task $task): Task
    {
        $task->update([
            'status' => 'completed',
        ]);

        return $task->fresh();
    }

    public function reopenTask(Task $task, string $status): Task
    {
        if ($task->status !== 'completed') {
            throw ValidationException::withMessages([
                'status' => 'Only completed tasks can be reopened.',
            ]);
        }

        if (! in_array($status, ['pending', 'in_progress'], true)) {
            throw ValidationException::withMessages([
                'status' => 'A reopened task must be pending or in progress.',
            ]);
        }

        $task->update([
            'status' => $status,
        ]);

        return $task->fresh();
    }

    public function deleteTask(Task $task): bool
    {
        return (bool) $task->delete();
    }
}
