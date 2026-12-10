<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTagRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    // Retrieve all tags belonging to the authenticated user
    public function index(Request $request)
    {
        $tags = $request->user()
            ->tags()
            ->ordered()
            ->get();

        return response()->json([
            'tags' => $tags,
        ]);
    }

    // Create a new tag
    public function store(StoreTagRequest $request)
    {
        $tag = $request->user()
            ->tags()
            ->create($request->validated());

        return response()->json([
            'message' => 'Tag created successfully.',
            'tag' => $tag,
        ], 201);
    }

    // Retrieve a specific tag
    public function show(Request $request, Tag $tag)
    {
        abort_unless($tag->user_id === $request->user()->id, 404);

        return response()->json([
            'tag' => $tag,
        ]);
    }

    // Update a tag
    public function update(UpdateTagRequest $request, Tag $tag)
    {
        abort_unless($tag->user_id === $request->user()->id, 404);

        $tag->update($request->validated());

        return response()->json([
            'message' => 'Tag updated successfully.',
            'tag' => $tag,
        ]);
    }

    // Delete a tag
    public function destroy(Request $request, Tag $tag)
    {
        abort_unless($tag->user_id === $request->user()->id, 404);

        $tag->delete();

        return response()->json([
            'message' => 'Tag deleted successfully.',
        ]);
    }
}
