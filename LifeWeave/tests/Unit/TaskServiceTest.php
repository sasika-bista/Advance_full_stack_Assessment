<?php

namespace Tests\Unit;

use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TaskServiceTest extends TestCase
{
    use RefreshDatabase;

    private TaskService $taskService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->taskService = app(TaskService::class);
    }

    private function createTask(array $overrides = []): Task
    {
        $user = User::factory()->create();

        return $user->tasks()->create(array_merge([
            'title' => 'Complete assignment',
            'description' => 'Finish the coursework.',
            'status' => 'pending',
            'priority' => 'medium',
        ], $overrides));
    }

    public function test_it_creates_a_task_for_the_user(): void
    {
        $user = User::factory()->create();

        $task = $this->taskService->createTask($user, [
            'title' => 'Study Laravel',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $user->id,
            'title' => 'Study Laravel',
        ]);
    }

    public function test_it_updates_a_task(): void
    {
        $task = $this->createTask();

        $updatedTask = $this->taskService->updateTask($task, [
            'title' => 'Updated assignment',
            'priority' => 'high',
        ]);

        $this->assertEquals('Updated assignment', $updatedTask->title);
        $this->assertEquals('high', $updatedTask->priority);
    }

    public function test_it_completes_a_task(): void
    {
        $task = $this->createTask();

        $completedTask = $this->taskService->completeTask($task);

        $this->assertEquals('completed', $completedTask->status);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'completed',
        ]);
    }

    public function test_it_reopens_a_completed_task_as_pending(): void
    {
        $task = $this->createTask([
            'status' => 'completed',
        ]);

        $reopenedTask = $this->taskService->reopenTask(
            $task,
            'pending'
        );

        $this->assertEquals('pending', $reopenedTask->status);
    }

    public function test_it_reopens_a_completed_task_as_in_progress(): void
    {
        $task = $this->createTask([
            'status' => 'completed',
        ]);

        $reopenedTask = $this->taskService->reopenTask(
            $task,
            'in_progress'
        );

        $this->assertEquals('in_progress', $reopenedTask->status);
    }

    public function test_it_cannot_reopen_a_task_that_is_not_completed(): void
    {
        $task = $this->createTask([
            'status' => 'pending',
        ]);

        $this->expectException(ValidationException::class);

        $this->taskService->reopenTask($task, 'in_progress');
    }

    public function test_it_cannot_reopen_a_task_with_an_invalid_status(): void
    {
        $task = $this->createTask([
            'status' => 'completed',
        ]);

        $this->expectException(ValidationException::class);

        $this->taskService->reopenTask($task, 'cancelled');
    }

    public function test_it_deletes_a_task(): void
    {
        $task = $this->createTask();

        $taskId = $task->id;

        $result = $this->taskService->deleteTask($task);

        $this->assertTrue($result);

        $this->assertDatabaseMissing('tasks', [
            'id' => $taskId,
        ]);
    }
}
