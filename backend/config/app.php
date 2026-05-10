<?php

use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;

return [
    'name'            => env('APP_NAME', 'Bank Rates'),
    'env'             => env('APP_ENV', 'production'),
    'debug'           => (bool) env('APP_DEBUG', false),
    'url'             => env('APP_URL', 'http://localhost'),
    'frontend_url'    => env('FRONTEND_URL', 'http://localhost:5173'),
    'asset_url'       => env('ASSET_URL'),
    'rates_cache_ttl' => (int) env('RATES_CACHE_TTL', 30),
    'timezone'        => env('APP_TIMEZONE', 'Europe/Kyiv'),
    'locale'          => env('APP_LOCALE', 'uk'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
    'faker_locale'    => env('APP_FAKER_LOCALE', 'uk_UA'),
    'cipher'          => 'AES-256-CBC',
    'key'             => env('APP_KEY'),
    'previous_keys'   => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],
    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store'  => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
     * Обовʼязково: не використовувати порожній масив — інакше Laravel
     * не підніме CacheServiceProvider тощо (“Target class [cache.store] does not exist”).
     */
    'providers' => ServiceProvider::defaultProviders()->merge([
        //
    ])->merge([
        //
    ])->merge([
        //
    ])->toArray(),

    'aliases' => Facade::defaultAliases()->merge([
        //
    ])->toArray(),
];
