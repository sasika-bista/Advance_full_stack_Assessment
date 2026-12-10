<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class JournalEntry extends Model
{
    protected $fillable = [
        'title',
        'content',
        'entry_date',
        'mood',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
        ];
    }

    // Query scopes

    public function scopeRecent(Builder $query): void
    {
        $query->orderByDesc('entry_date');
    }

    public function scopeForDate(Builder $query, $date): void
    {
        $query->whereDate('entry_date', $date);
    }

    // Relationships

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            Tag::class,
            'journal_entry_tag'
        );
    }
}
