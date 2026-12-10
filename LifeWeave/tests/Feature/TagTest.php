
<?php

use App\Models\User;

// 1. Retrieve own tags
test('authenticated user can retrieve their own tags', function () {
    $user = User::factory()->create();

    $user->tags()->createMany([
        ['name' => 'Personal'],
        ['name' => 'Ideas'],
    ]);

    $response = $this->actingAs($user)
        ->getJson('/api/tags');

    $response->assertStatus(200)
        ->assertJsonCount(2, 'tags')
        ->assertJsonFragment(['name' => 'Personal'])
        ->assertJsonFragment(['name' => 'Ideas']);
});

// 2. Create a tag
test('authenticated user can create a tag', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/tags', [
            'name' => 'Travel',
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('tag.name', 'Travel');

    $this->assertDatabaseHas('tags', [
        'user_id' => $user->id,
        'name' => 'Travel',
    ]);
});

// 3. Users cannot see other users' tags
test('user cannot see another users tags', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $user2->tags()->create([
        'name' => 'Private Tag',
    ]);

    $response = $this->actingAs($user1)
        ->getJson('/api/tags');

    $response->assertStatus(200)
        ->assertJsonCount(0, 'tags')
        ->assertJsonMissing(['name' => 'Private Tag']);
});

// 4. Retrieve a specific tag
test('authenticated user can retrieve their own tag', function () {
    $user = User::factory()->create();

    $tag = $user->tags()->create([
        'name' => 'Memories',
    ]);

    $response = $this->actingAs($user)
        ->getJson("/api/tags/{$tag->id}");

    $response->assertStatus(200)
        ->assertJsonPath('tag.name', 'Memories');
});

// 5. Cannot retrieve another user's tag
test('user cannot retrieve another users tag', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $tag = $user2->tags()->create([
        'name' => 'Private Tag',
    ]);

    $response = $this->actingAs($user1)
        ->getJson("/api/tags/{$tag->id}");

    $response->assertStatus(404);
});

// 6. Update own tag
test('authenticated user can update their own tag', function () {
    $user = User::factory()->create();

    $tag = $user->tags()->create([
        'name' => 'Old Name',
    ]);

    $response = $this->actingAs($user)
        ->putJson("/api/tags/{$tag->id}", [
            'name' => 'Updated Name',
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('tag.name', 'Updated Name');

    $this->assertDatabaseHas('tags', [
        'id' => $tag->id,
        'name' => 'Updated Name',
    ]);
});

// 7. Cannot update another user's tag
test('user cannot update another users tag', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $tag = $user2->tags()->create([
        'name' => 'Private Tag',
    ]);

    $response = $this->actingAs($user1)
        ->putJson("/api/tags/{$tag->id}", [
            'name' => 'Hacked Tag',
        ]);

    $response->assertStatus(404);

    $this->assertDatabaseHas('tags', [
        'id' => $tag->id,
        'name' => 'Private Tag',
    ]);
});

// 8. Delete own tag
test('authenticated user can delete their own tag', function () {
    $user = User::factory()->create();

    $tag = $user->tags()->create([
        'name' => 'Temporary Tag',
    ]);

    $response = $this->actingAs($user)
        ->deleteJson("/api/tags/{$tag->id}");

    $response->assertStatus(200)
        ->assertJson([
            'message' => 'Tag deleted successfully.',
        ]);

    $this->assertDatabaseMissing('tags', [
        'id' => $tag->id,
    ]);
});

// 9. Cannot delete another user's tag
test('user cannot delete another users tag', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $tag = $user2->tags()->create([
        'name' => 'Private Tag',
    ]);

    $response = $this->actingAs($user1)
        ->deleteJson("/api/tags/{$tag->id}");

    $response->assertStatus(404);

    $this->assertDatabaseHas('tags', [
        'id' => $tag->id,
        'name' => 'Private Tag',
    ]);
});

// 10. Tag name is required
test('tag name is required', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/tags', [
            'name' => '',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

// 11. Tag names must be unique per user
test('user cannot create duplicate tag names', function () {
    $user = User::factory()->create();

    $user->tags()->create([
        'name' => 'Ideas',
    ]);

    $response = $this->actingAs($user)
        ->postJson('/api/tags', [
            'name' => 'Ideas',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

// 12. Different users can have tags with the same name
test('different users can create tags with the same name', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $user1->tags()->create(['name' => 'Travel']);

    $response = $this->actingAs($user2)
        ->postJson('/api/tags', [
            'name' => 'Travel',
        ]);

    $response->assertStatus(201);

    $this->assertDatabaseCount('tags', 2);
});

// 13. Unauthenticated users cannot access tags
test('unauthenticated user cannot access tags', function () {
    $response = $this->getJson('/api/tags');

    $response->assertUnauthorized();
});

// 14. Deleting a tag preserves journal entries
test('deleting a tag preserves its journal entries', function () {
    $user = User::factory()->create();

    $tag = $user->tags()->create([
        'name' => 'Memories',
    ]);

    $entry = $user->journalEntries()->create([
        'title' => 'My Travel Memories',
        'content' => 'A memorable journey.',
        'entry_date' => now()->toDateString(),
    ]);

    $entry->tags()->attach($tag->id);

    $this->actingAs($user)
        ->deleteJson("/api/tags/{$tag->id}")
        ->assertStatus(200);

    $this->assertDatabaseHas('journal_entries', [
        'id' => $entry->id,
        'title' => 'My Travel Memories',
    ]);

    $this->assertDatabaseMissing('tags', [
        'id' => $tag->id,
    ]);

    $this->assertDatabaseMissing('journal_entry_tag', [
        'journal_entry_id' => $entry->id,
        'tag_id' => $tag->id,
    ]);
});

// 15. Users cannot update a tag to a duplicate name
test('user cannot update a tag to an existing tag name', function () {
    $user = User::factory()->create();

    $user->tags()->createMany([
        ['name' => 'Personal'],
        ['name' => 'Travel'],
    ]);

    $tag = $user->tags()->where('name', 'Travel')->first();

    $response = $this->actingAs($user)
        ->putJson("/api/tags/{$tag->id}", [
            'name' => 'Personal',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});
