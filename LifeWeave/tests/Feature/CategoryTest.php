
<?php

use App\Models\User;

// 1. Retrieve own categories
test('authenticated user can retrieve their own categories', function () {
    $user = User::factory()->create();

    $user->categories()->createMany([
        ['name' => 'Study'],
        ['name' => 'Work'],
    ]);

    $response = $this->actingAs($user)
        ->getJson('/api/categories');

    $response->assertStatus(200)
        ->assertJsonCount(2, 'categories')
        ->assertJsonFragment(['name' => 'Study'])
        ->assertJsonFragment(['name' => 'Work']);
});

// 2. Create a category
test('authenticated user can create a category', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/categories', [
            'name' => 'University',
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('category.name', 'University');

    $this->assertDatabaseHas('categories', [
        'user_id' => $user->id,
        'name' => 'University',
    ]);
});

// 3. Users cannot see other users' categories
test('user cannot see another users categories', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $user2->categories()->create([
        'name' => 'Private Category',
    ]);

    $response = $this->actingAs($user1)
        ->getJson('/api/categories');

    $response->assertStatus(200)
        ->assertJsonCount(0, 'categories')
        ->assertJsonMissing(['name' => 'Private Category']);
});

// 4. Update own category
test('authenticated user can update their own category', function () {
    $user = User::factory()->create();

    $category = $user->categories()->create([
        'name' => 'Old Name',
    ]);

    $response = $this->actingAs($user)
        ->putJson("/api/categories/{$category->id}", [
            'name' => 'Updated Name',
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('category.name', 'Updated Name');

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Updated Name',
    ]);
});

// 5. Cannot update another user's category
test('user cannot update another users category', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $category = $user2->categories()->create([
        'name' => 'Private Category',
    ]);

    $response = $this->actingAs($user1)
        ->putJson("/api/categories/{$category->id}", [
            'name' => 'Hacked Category',
        ]);

    $response->assertStatus(404);

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Private Category',
    ]);
});

// 6. Delete own category
test('authenticated user can delete their own category', function () {
    $user = User::factory()->create();

    $category = $user->categories()->create([
        'name' => 'Temporary Category',
    ]);

    $response = $this->actingAs($user)
        ->deleteJson("/api/categories/{$category->id}");

    $response->assertStatus(200)
        ->assertJson([
            'message' => 'Category deleted successfully.',
        ]);

    $this->assertDatabaseMissing('categories', [
        'id' => $category->id,
    ]);
});

// 7. Cannot delete another user's category
test('user cannot delete another users category', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $category = $user2->categories()->create([
        'name' => 'Private Category',
    ]);

    $response = $this->actingAs($user1)
        ->deleteJson("/api/categories/{$category->id}");

    $response->assertStatus(404);

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Private Category',
    ]);
});

// 8. Deleting a category preserves its tasks
test('deleting a category preserves its tasks', function () {
    $user = User::factory()->create();

    $category = $user->categories()->create([
        'name' => 'Study',
    ]);

    $task = $user->tasks()->create([
        'category_id' => $category->id,
        'title' => 'Complete assignment',
        'status' => 'pending',
    ]);

    $this->actingAs($user)
        ->deleteJson("/api/categories/{$category->id}")
        ->assertStatus(200);

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'category_id' => null,
        'title' => 'Complete assignment',
    ]);
});

// 9. Category name is required
test('category name is required', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/categories', [
            'name' => '',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

// 10. Category names must be unique per user
test('user cannot create duplicate category names', function () {
    $user = User::factory()->create();

    $user->categories()->create([
        'name' => 'Study',
    ]);

    $response = $this->actingAs($user)
        ->postJson('/api/categories', [
            'name' => 'Study',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

// 11. Different users can have categories with the same name
test('different users can create categories with the same name', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $user1->categories()->create(['name' => 'Study']);

    $response = $this->actingAs($user2)
        ->postJson('/api/categories', [
            'name' => 'Study',
        ]);

    $response->assertStatus(201);

    $this->assertDatabaseCount('categories', 2);
});

// 12. Unauthenticated users cannot access categories
test('unauthenticated user cannot access categories', function () {
    $response = $this->getJson('/api/categories');

    $response->assertUnauthorized();
});
