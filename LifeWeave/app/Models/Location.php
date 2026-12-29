<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'latitude',
        'longitude',
    ];

    public function scopeWithCoordinates(Builder $query): void
    {
        $query->whereNotNull('latitude')
            ->whereNotNull('longitude');
    }

    public function scopeWithoutCoordinates(Builder $query): void
    {
        $query->whereNull('latitude')
            ->orWhereNull('longitude');
    }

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
