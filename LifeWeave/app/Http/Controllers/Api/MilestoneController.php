<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMilestoneRequest;
use App\Http\Requests\UpdateMilestoneRequest;
use App\Models\Milestone;
use Illuminate\Http\Request;

class MilestoneController extends Controller
{
    public function index(Request $request)
    {
        $milestones = $request->user()
            ->milestones()
            ->with(['goal', 'project'])
            ->withCount('tasks')
            ->latest()
            ->get();

        return response()->json([
            'milestones' => $milestones,
        ]);
    }

    public function store(StoreMilestoneRequest $request)
    {
        $milestone = $request->user()
            ->milestones()
            ->create($request->validated());

        return response()->json([
            'message' => 'Milestone created successfully.',
            'milestone' => $milestone->load(['goal', 'project']),
        ], 201);
    }

    public function show(Request $request, Milestone $milestone)
    {
        abort_unless(
            $milestone->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'milestone' => $milestone
                ->load(['goal', 'project'])
                ->loadCount('tasks'),
        ]);
    }

    public function update(
        UpdateMilestoneRequest $request,
        Milestone $milestone
    ) {
        abort_unless(
            $milestone->user_id === $request->user()->id,
            404
        );

        $milestone->update($request->validated());

        return response()->json([
            'message' => 'Milestone updated successfully.',
            'milestone' => $milestone->load(['goal', 'project']),
        ]);
    }

    public function destroy(Request $request, Milestone $milestone)
    {
        abort_unless(
            $milestone->user_id === $request->user()->id,
            404
        );

        $milestone->delete();

        return response()->json([
            'message' => 'Milestone deleted successfully.',
        ]);
    }
}
