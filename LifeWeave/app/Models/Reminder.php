<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    protected $fillable = [
        'task_id',
        'type',
        'trigger_mode',
        'trigger_at',
        'offset_minutes',
        'user_location_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'trigger_at' => 'datetime',
            'offset_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // Query scopes

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeInactive(Builder $query): void
    {
        $query->where('is_active', false);
    }

    // Relationships

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function userLocation(): BelongsTo
    {
        return $this->belongsTo(UserLocation::class);
    }
}
