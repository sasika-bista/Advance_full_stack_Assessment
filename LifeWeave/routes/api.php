<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\JournalEntryController;
use App\Http\Controllers\Api\GoalController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\MilestoneController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\HabitController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\UserLocationController;
use App\Http\Controllers\Api\HabitLogController;
use App\Http\Controllers\Api\ReminderController;
// Public routes

Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'LifeWeave API is working!',
    ]);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);


// Protected routes

Route::middleware('auth:sanctum')->group(function () {

    // Authentication
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // Categories
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('tags', TagController::class);
    // Journal Entries
    Route::apiResource('journal-entries', JournalEntryController::class);
    // Goals
    Route::apiResource('goals', GoalController::class);
    // Projects
    Route::apiResource('projects', ProjectController::class);
    // Milestones
    Route::apiResource('milestones', MilestoneController::class);
    // Tasks
    Route::apiResource('tasks', TaskController::class);
    //Habits
    Route::apiResource('habits', HabitController::class);
    // Habits
    Route::get(
        '/habits/{habit}/statistics',
        [HabitController::class, 'statistics']
    );
    // Events
    Route::apiResource('events', EventController::class);
    // Locations
    Route::apiResource('locations', LocationController::class);
    // User Locations
    Route::apiResource('user-locations', UserLocationController::class);
    // Habit Logs
    Route::apiResource('habit-logs', HabitLogController::class);
    // Reminders
    Route::apiResource('reminders', ReminderController::class);
});
