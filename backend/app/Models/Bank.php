<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bank extends Model
{
    protected $fillable = [
        'slug', 'name', 'description', 'logo_url', 'website',
        'phone', 'email', 'legal_address', 'rating', 'is_active',
    ];

    protected $casts = [
        'rating'    => 'float',
        'is_active' => 'boolean',
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function exchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }

    /** Latest rate per currency for this bank */
    public function latestRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class)
            ->where('source', 'minfin')
            ->orderByDesc('fetched_at');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
