<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Branch extends Model
{
    protected $fillable = [
        'bank_id', 'name', 'address', 'city',
        'latitude', 'longitude', 'phone', 'working_hours', 'is_active',
    ];

    protected $casts = [
        'latitude'  => 'float',
        'longitude' => 'float',
        'is_active' => 'boolean',
    ];

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * Haversine distance in km from given coordinates.
     * Used for raw DB queries only; for collection filtering use the service.
     */
    public function scopeNearby($query, float $lat, float $lng, float $radiusKm = 5)
    {
        $haversine = "(6371 * acos(
            cos(radians({$lat})) * cos(radians(latitude))
            * cos(radians(longitude) - radians({$lng}))
            + sin(radians({$lat})) * sin(radians(latitude))
        ))";

        return $query
            ->selectRaw("*, {$haversine} AS distance")
            ->whereRaw("{$haversine} <= ?", [$radiusKm])
            ->orderByRaw($haversine);
    }
}
