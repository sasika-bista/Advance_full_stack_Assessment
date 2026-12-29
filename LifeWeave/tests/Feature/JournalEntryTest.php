
<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ==========================================
// RETRIEVE JOURNAL ENTRIES
// ==========================================

test('authenticated user can retrieve their own journal entries', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $user->journalEntries()->create([
        'title' => 'My Entry',
        'content' => 'My personal thoughts.',
        'entry_date' => '2026-12-10',
    ]);

    $otherUser->journalEntries()->create([
        'title' => 'Other Entry',
        'content' => 'Someone else thoughts.',
        'entry_date' => '2026-12-10',
    ]);

    $this->actingAs($user)
        ->getJson('/api/journal-entries')
        ->assertOk()
        ->assertJsonCount(1, 'journal_entries')
        ->assertJsonPath('journal_entries.0.title', 'My Entry');
});

test('user can retrieve their own journal entry', function () {
    $user = User::factory()->create();

    $entry = $user->journalEntries()->create([
        'title' => 'My Entry',
        'content' => 'Some thoughts.',
        'entry_date' => '2026-12-10',
    ]);

    $this->actingAs($user)
        ->getJson("/api/journal-entries/{$entry->id}")
        ->assertOk()
        ->assertJsonPath('journal_entry.title', 'My Entry');
});

test('user cannot retrieve another users journal entry', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $entry = $otherUser->journalEntries()->create([
        'title' => 'Private Entry',
        'content' => 'Private thoughts.',
        'entry_date' => '2026-12-10',
    ]);

    $this->actingAs($user)
        ->getJson("/api/journal-entries/{$entry->id}")
        ->assertNotFound();
});

// ==========================================
// CREATE JOURNAL ENTRIES
// ==========================================

test('authenticated user can create a journal entry', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/journal-entries', [
            'title' => 'My First Entry',
            'content' => 'Today was a good day.',
            'entry_date' => '2026-12-10',
            'mood' => 'Happy',
        ])
        ->assertCreated()
        ->assertJsonPath('journal_entry.title', 'My First Entry');

    $this->assertDatabaseHas('journal_entries', [
        'user_id' => $user->id,
        'title' => 'My First Entry',
        'mood' => 'Happy',
    ]);
});

test('user can create a journal entry without a mood', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/journal-entries', [
            'title' => 'No Mood Entry',
            'content' => 'Just writing my thoughts.',
            'entry_date' => '2026-12-10',
        ])
        ->assertCreated()
        ->assertJsonPath('journal_entry.mood', null);
});

test('user can create a journal entry with their own tags', function () {
    $user = User::factory()->create();

    $tag = $user->tags()->create([
        'name' => 'Ideas',
    ]);

    $response = $this->actingAs($user)
        ->postJson('/api/journal-entries', [
            'title' => 'An Idea',
            'content' => 'I have a new project idea.',
            'entry_date' => '2026-12-10',
            'tags' => [$tag->id],
        ])
        ->assertCreated();

    $entryId = $response->json('journal_entry.id');

    $this->assertDatabaseHas('journal_entry_tag', [
        'journal_entry_id' => $entryId,
        'tag_id' => $tag->id,
    ]);
});

test('user cannot attach another users tag to their journal entry', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $otherTag = $otherUser->tags()->create([
        'name' => 'Private Tag',
    ]);

    $this->actingAs($user)
        ->postJson('/api/journal-entries', [
            'title' => 'My Entry',
            'content' => 'Some thoughts.',
            'entry_date' => '2026-12-10',
            'tags' => [$otherTag->id],
        ])
        ->assertUnprocessable();

    $this->assertDatabaseMissing('journal_entries', [
        'user_id' => $user->id,
        'title' => 'My Entry',
    ]);
});

// ==========================================
// UPDATE JOURNAL ENTRIES
// ==========================================

test('user can update their own journal entry', function () {
    $user = User::factory()->create();

    $entry = $user->journalEntries()->create([
        'title' => 'Old Title',
        'content' => 'Old content.',
        'entry_date' => '2026-12-10',
    ]);

    $this->actingAs($user)
        ->putJson("/api/journal-entries/{$entry->id}", [
            'title' => 'Updated Title',
            'content' => 'Updated content.',
            'entry_date' => '2026-12-11',
            'mood' => 'Grateful',
        ])
        ->assertOk()
        ->assertJsonPath('journal_entry.title', 'Updated Title');

    $this->assertDatabaseHas('journal_entries', [
        'id' => $entry->id,
        'title' => 'Updated Title',
        'content' => 'Updated content.',
        'mood' => 'Grateful',
    ]);
});

test('user cannot update another users journal entry', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $entry = $otherUser->journalEntries()->create([
        'title' => 'Private Entry',
        'content' => 'Private content.',
        'entry_date' => '2026-12-10',
    ]);

    $this->actingAs($user)
        ->putJson("/api/journal-entries/{$entry->id}", [
            'title' => 'Changed Title',
            'content' => 'Changed content.',
            'entry_date' => '2026-12-11',
        ])
        ->assertNotFound();

    $this->assertDatabaseHas('journal_entries', [
        'id' => $entry->id,
        'title' => 'Private Entry',
    ]);
});

test('updating journal entry tags replaces existing tags', function () {
    $user = User::factory()->create();

    $oldTag = $user->tags()->create(['name' => 'Old']);
    $newTag = $user->tags()->create(['name' => 'New']);

    $entry = $user->journalEntries()->create([
        'title' => 'My Entry',
        'content' => 'Some thoughts.',
        'entry_date' => '2026-12-10',
    ]);

    $entry->tags()->attach($oldTag->id);

    $this->actingAs($user)
        ->putJson("/api/journal-entries/{$entry->id}", [
            'title' => 'My Entry',
            'content' => 'Updated thoughts.',
            'entry_date' => '2026-12-10',
            'tags' => [$newTag->id],
        ])
        ->assertOk();

    $this->assertDatabaseMissing('journal_entry_tag', [
        'journal_entry_id' => $entry->id,
        'tag_id' => $oldTag->id,
    ]);

    $this->assertDatabaseHas('journal_entry_tag', [
        'journal_entry_id' => $entry->id,
        'tag_id' => $newTag->id,
    ]);
});

test('omitting tags during update preserves existing tag associations', function () {
    $user = User::factory()->create();

    $tag = $user->tags()->create(['name' => 'Ideas']);

    $entry = $user->journalEntries()->create([
        'title' => 'My Entry',
        'content' => 'Some thoughts.',
        'entry_date' => '2026-12-10',
    ]);

    $entry->tags()->attach($tag->id);

    $this->actingAs($user)
        ->putJson("/api/journal-entries/{$entry->id}", [
            'title' => 'Updated Entry',
            'content' => 'Updated thoughts.',
            'entry_date' => '2026-12-11',
        ])
        ->assertOk();

    $this->assertDatabaseHas('journal_entry_tag', [
        'journal_entry_id' => $entry->id,
        'tag_id' => $tag->id,
    ]);
});

test('sending an empty tags array removes all tag associations', function () {
    $user = User::factory()->create();

    $tag = $user->tags()->create(['name' => 'Ideas']);

    $entry = $user->journalEntries()->create([
        'title' => 'My Entry',
        'content' => 'Some thoughts.',
        'entry_date' => '2026-12-10',
    ]);

    $entry->tags()->attach($tag->id);

    $this->actingAs($user)
        ->putJson("/api/journal-entries/{$entry->id}", [
            'title' => 'My Entry',
            'content' => 'Updated thoughts.',
            'entry_date' => '2026-12-10',
            'tags' => [],
        ])
        ->assertOk();

    $this->assertDatabaseMissing('journal_entry_tag', [
        'journal_entry_id' => $entry->id,
        'tag_id' => $tag->id,
    ]);
});

// ==========================================
// DELETE JOURNAL ENTRIES
// ==========================================

test('user can delete their own journal entry', function () {
    $user = User::factory()->create();

    $tag = $user->tags()->create([
        'name' => 'Ideas',
    ]);

    $entry = $user->journalEntries()->create([
        'title' => 'Entry to Delete',
        'content' => 'Some thoughts.',
        'entry_date' => '2026-12-10',
    ]);

    $entry->tags()->attach($tag->id);

    $this->actingAs($user)
        ->deleteJson("/api/journal-entries/{$entry->id}")
        ->assertOk();

    $this->assertDatabaseMissing('journal_entries', [
        'id' => $entry->id,
    ]);

    $this->assertDatabaseHas('tags', [
        'id' => $tag->id,
    ]);

    $this->assertDatabaseMissing('journal_entry_tag', [
        'journal_entry_id' => $entry->id,
        'tag_id' => $tag->id,
    ]);
});

test('user cannot delete another users journal entry', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $entry = $otherUser->journalEntries()->create([
        'title' => 'Private Entry',
        'content' => 'Private content.',
        'entry_date' => '2026-12-10',
    ]);

    $this->actingAs($user)
        ->deleteJson("/api/journal-entries/{$entry->id}")
        ->assertNotFound();

    $this->assertDatabaseHas('journal_entries', [
        'id' => $entry->id,
    ]);
});

// ==========================================
// VALIDATION
// ==========================================

test('journal entry title is required', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/journal-entries', [
            'content' => 'Some thoughts.',
            'entry_date' => '2026-12-10',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('title');
});

test('journal entry content is required', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/journal-entries', [
            'title' => 'My Entry',
            'entry_date' => '2026-12-10',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('content');
});

test('journal entry date is required', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/journal-entries', [
            'title' => 'My Entry',
            'content' => 'Some thoughts.',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('entry_date');
});

// ==========================================
// AUTHENTICATION
// ==========================================

test('unauthenticated user cannot access journal entries', function () {
    $this->getJson('/api/journal-entries')
        ->assertUnauthorized();
});
