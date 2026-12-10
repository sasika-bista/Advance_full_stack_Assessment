<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // Retrieve all categories belonging to the authenticated user
    public function index(Request $request)
    {
        $categories = $request->user()
            ->categories()
            ->ordered()
            ->get();

        return response()->json([
            'categories' => $categories,
        ]);
    }

    // Create a new category
    public function store(StoreCategoryRequest $request)
    {
        $category = $request->user()
            ->categories()
            ->create($request->validated());

        return response()->json([
            'message' => 'Category created successfully.',
            'category' => $category,
        ], 201);
    }

    // Retrieve a specific category
    public function show(Request $request, Category $category)
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        return response()->json([
            'category' => $category,
        ]);
    }

    // Update a category
    public function update(Request $request, Category $category)
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::unique('categories', 'name')
                    ->where('user_id', $request->user()->id)
                    ->ignore($category->id),
            ],
        ]);

        $category->update($validated);

        return response()->json([
            'message' => 'Category updated successfully.',
            'category' => $category,
        ]);
    }

    // Delete a category
    public function destroy(Request $request, Category $category)
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        $category->delete();

        return response()->json([
            'message' => 'Category deleted successfully.',
        ]);
    }
}
