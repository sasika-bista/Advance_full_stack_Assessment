<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    protected $fillable = [
        'name',
    ];

    // Query scope

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('name');
    }

    // Relationships

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function journalEntries(): BelongsToMany
    {
        return $this->belongsToMany(
            JournalEntry::class,
            'journal_entry_tag'
        );
    }
}
