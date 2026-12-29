<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_location_id',
        'title',
        'description',
        'start_at',
        'end_at',
        'recurrence_frequency',
        'recurrence_interval',
        'recurrence_days',
        'recurrence_until',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'recurrence_interval' => 'integer',
            'recurrence_days' => 'array',
            'recurrence_until' => 'date',
        ];
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->where('start_at', '>=', now());
    }

    public function scopePast(Builder $query): void
    {
        $query->where('end_at', '<', now());
    }

    public function scopeRecurring(Builder $query): void
    {
        $query->whereNotNull('recurrence_frequency');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function userLocation(): BelongsTo
    {
        return $this->belongsTo(UserLocation::class);
    }

    public function eventOccurrences(): HasMany
    {
        return $this->hasMany(EventOccurrence::class);
    }
}
