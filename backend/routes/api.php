<?php

use App\Http\Controllers\Api\V1\BankController;
use App\Http\Controllers\Api\V1\BranchController;
use App\Http\Controllers\Api\V1\CurrencyController;
use App\Http\Controllers\Api\V1\RateController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {

    // Banks
    Route::get('banks', [BankController::class, 'index']);
    Route::get('banks/{bank:slug}', [BankController::class, 'show']);

    // Currencies
    Route::get('currencies', [CurrencyController::class, 'index']);

    // Exchange rates
    Route::get('rates', [RateController::class, 'index']);
    Route::get('rates/nbu', [RateController::class, 'nbu']);
    Route::get('rates/history', [RateController::class, 'history']);

    // Nearest branches (geolocation)
    Route::get('branches/nearest', [BranchController::class, 'nearest']);
});
