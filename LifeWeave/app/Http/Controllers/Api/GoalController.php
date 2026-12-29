<?php

namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGoalRequest;
use App\Http\Requests\UpdateGoalRequest;
use App\Models\Goal;
use Illuminate\Http\Request;

class GoalController extends Controller
{
    // Retrieve all goals belonging to the authenticated user
    public function index(Request $request)
    {
        $goals = $request->user()
            ->goals()
            ->withCount(['projects', 'milestones', 'tasks'])
            ->latest()
            ->get();

        return response()->json([
            'goals' => $goals,
        ]);
    }

    // Create a new goal
    public function store(StoreGoalRequest $request)
    {
        $validated = $request->validated();

        $goal = $request->user()
            ->goals()
            ->create($validated);

        return response()->json([
            'message' => 'Goal created successfully.',
            'goal' => $goal,
        ], 201);
    }

    // Retrieve a specific goal
    public function show(Request $request, Goal $goal)
    {
        abort_unless(
            $goal->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'goal' => $goal->loadCount([
                'projects',
                'milestones',
                'tasks',
            ]),
        ]);
    }

    // Update a goal
    public function update(
        UpdateGoalRequest $request,
        Goal $goal
    ) {
        abort_unless(
            $goal->user_id === $request->user()->id,
            404
        );

        $goal->update($request->validated());

        return response()->json([
            'message' => 'Goal updated successfully.',
            'goal' => $goal,
        ]);
    }

    // Delete a goal
    public function destroy(Request $request, Goal $goal)
    {
        abort_unless(
            $goal->user_id === $request->user()->id,
            404
        );

        $goal->delete();

        return response()->json([
            'message' => 'Goal deleted successfully.',
        ]);
    }
}
