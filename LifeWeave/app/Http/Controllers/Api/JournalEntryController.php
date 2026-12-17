<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJournalEntryRequest;
use App\Http\Requests\UpdateJournalEntryRequest;
use App\Models\JournalEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalEntryController extends Controller
{
    // Retrieve all journal entries belonging to the authenticated user
    public function index(Request $request)
    {
        $entries = $request->user()
            ->journalEntries()
            ->with('tags')
            ->recent()
            ->get();

        return response()->json([
            'journal_entries' => $entries,
        ]);
    }

    // Create a journal entry
    public function store(StoreJournalEntryRequest $request)
    {
        $validated = $request->validated();

        $entry = DB::transaction(function () use ($request, $validated) {
            $entry = $request->user()
                ->journalEntries()
                ->create([
                    'title' => $validated['title'],
                    'content' => $validated['content'],
                    'entry_date' => $validated['entry_date'],
                    'mood' => $validated['mood'] ?? null,
                ]);

            if (array_key_exists('tags', $validated)) {
                $entry->tags()->sync($validated['tags'] ?? []);
            }

            return $entry;
        });

        return response()->json([
            'message' => 'Journal entry created successfully.',
            'journal_entry' => $entry->load('tags'),
        ], 201);
    }

    // Retrieve a specific journal entry
    public function show(Request $request, JournalEntry $journalEntry)
    {
        abort_unless(
            $journalEntry->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'journal_entry' => $journalEntry->load('tags'),
        ]);
    }

    // Update a journal entry
    public function update(
        UpdateJournalEntryRequest $request,
        JournalEntry $journalEntry
    ) {
        abort_unless(
            $journalEntry->user_id === $request->user()->id,
            404
        );

        $validated = $request->validated();

        DB::transaction(function () use ($journalEntry, $validated) {
            $journalEntry->update([
                'title' => $validated['title'],
                'content' => $validated['content'],
                'entry_date' => $validated['entry_date'],
                'mood' => $validated['mood'] ?? null,
            ]);

            if (array_key_exists('tags', $validated)) {
                $journalEntry->tags()->sync($validated['tags'] ?? []);
            }
        });

        return response()->json([
            'message' => 'Journal entry updated successfully.',
            'journal_entry' => $journalEntry->load('tags'),
        ]);
    }

    // Delete a journal entry
    public function destroy(Request $request, JournalEntry $journalEntry)
    {
        abort_unless(
            $journalEntry->user_id === $request->user()->id,
            404
        );

        $journalEntry->delete();

        return response()->json([
            'message' => 'Journal entry deleted successfully.',
        ]);
    }
}
