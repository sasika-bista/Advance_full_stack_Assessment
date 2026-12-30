<?php

namespace App\Services;

use App\Models\Reminder;
use App\Models\Task;
use Illuminate\Validation\ValidationException;

class ReminderService
{
    /**
     * Create a reminder for a task.
     */
    public function createReminder(Task $task, array $data): Reminder
    {
        // Time reminders require a task due date.
        if (
            $data['type'] === 'time' &&
            ! $task->due_date
        ) {
            throw ValidationException::withMessages([
                'task_id' => 'Time reminders require a task with a due date.',
            ]);
        }

        return $task->reminders()->create([
            'type' => $data['type'],
            'trigger_mode' => $data['trigger_mode'] ?? null,
            'trigger_at' => $data['trigger_at'] ?? null,
            'offset_minutes' => $data['offset_minutes'] ?? null,
            'user_location_id' => $data['user_location_id'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * Update an existing reminder.
     */
    public function updateReminder(
        Reminder $reminder,
        array $data
    ): Reminder {
        $reminder->update($data);

        return $reminder->fresh();
    }

    /**
     * Delete an existing reminder.
     */
    public function deleteReminder(Reminder $reminder): bool
    {
        return (bool) $reminder->delete();
    }
}
