<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    // Retrieve all projects belonging to the authenticated user
    public function index(Request $request)
    {
        $projects = $request->user()
            ->projects()
            ->with('goal')
            ->withCount(['milestones', 'tasks'])
            ->latest()
            ->get();

        return response()->json([
            'projects' => $projects,
        ]);
    }

    // Create a new project
    public function store(StoreProjectRequest $request)
    {
        $project = $request->user()
            ->projects()
            ->create($request->validated());

        return response()->json([
            'message' => 'Project created successfully.',
            'project' => $project->load('goal'),
        ], 201);
    }

    // Retrieve a specific project
    public function show(Request $request, Project $project)
    {
        abort_unless(
            $project->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'project' => $project
                ->load('goal')
                ->loadCount(['milestones', 'tasks']),
        ]);
    }

    // Update a project
    public function update(
        UpdateProjectRequest $request,
        Project $project
    ) {
        abort_unless(
            $project->user_id === $request->user()->id,
            404
        );

        $project->update($request->validated());

        return response()->json([
            'message' => 'Project updated successfully.',
            'project' => $project->load('goal'),
        ]);
    }

    // Delete a project
    public function destroy(Request $request, Project $project)
    {
        abort_unless(
            $project->user_id === $request->user()->id,
            404
        );

        $project->delete();

        return response()->json([
            'message' => 'Project deleted successfully.',
        ]);
    }
}
