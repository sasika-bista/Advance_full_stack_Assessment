<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HabitLog extends Model
{
    protected $fillable = [
        'habit_id',
        'log_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
        ];
    }

    // Query scopes

    public function scopeCompleted(Builder $query): void
    {
        $query->where('status', 'completed');
    }

    public function scopeMissed(Builder $query): void
    {
        $query->where('status', 'missed');
    }

    // Relationships

    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }
}
