<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Location extends Model
{
    protected $fillable = [
        'name',
        'address',
        'latitude',
        'longitude',
    ];

    // Query scopes

    public function scopeWithCoordinates(Builder $query): void
    {
        $query->whereNotNull('latitude')
            ->whereNotNull('longitude');
    }

    public function scopeWithoutCoordinates(Builder $query): void
    {
        $query->where(function (Builder $query) {
            $query->whereNull('latitude')
                ->orWhereNull('longitude');
        });
    }

    // Relationships

    public function userLocations(): HasMany
    {
        return $this->hasMany(UserLocation::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_locations')
            ->withPivot(['id', 'label'])
            ->withTimestamps();
    }
}
