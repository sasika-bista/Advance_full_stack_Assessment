<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventOccurrence extends Model
{
    protected $fillable = [
        'event_id',
        'original_start_at',
        'override_start_at',
        'override_end_at',
        'override_title',
        'override_description',
        'override_user_location_id',
        'is_cancelled',
    ];

    protected function casts(): array
    {
        return [
            'original_start_at' => 'datetime',
            'override_start_at' => 'datetime',
            'override_end_at' => 'datetime',
            'is_cancelled' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function overrideUserLocation(): BelongsTo
    {
        return $this->belongsTo(
            UserLocation::class,
            'override_user_location_id'
        );
    }
}

