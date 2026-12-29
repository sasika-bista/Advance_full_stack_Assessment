<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHabitRequest;
use App\Http\Requests\UpdateHabitRequest;
use App\Models\Habit;
use Illuminate\Http\Request;

class HabitController extends Controller
{
    public function index(Request $request)
    {
        $habits = $request->user()
            ->habits()
            ->withCount('habitLogs')
            ->latest()
            ->get();

        return response()->json([
            'habits' => $habits,
        ]);
    }

    public function store(StoreHabitRequest $request)
    {
        $habit = $request->user()
            ->habits()
            ->create($request->validated());

        return response()->json([
            'message' => 'Habit created successfully.',
            'habit' => $habit,
        ], 201);
    }

    public function show(Request $request, Habit $habit)
    {
        abort_unless(
            $habit->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'habit' => $habit->loadCount('habitLogs'),
        ]);
    }

    public function update(
        UpdateHabitRequest $request,
        Habit $habit
    ) {
        abort_unless(
            $habit->user_id === $request->user()->id,
            404
        );

        $habit->update($request->validated());

        return response()->json([
            'message' => 'Habit updated successfully.',
            'habit' => $habit,
        ]);
    }

    public function destroy(Request $request, Habit $habit)
    {
        abort_unless(
            $habit->user_id === $request->user()->id,
            404
        );

        $habit->delete();

        return response()->json([
            'message' => 'Habit and its logs deleted successfully.',
        ]);
    }
}
