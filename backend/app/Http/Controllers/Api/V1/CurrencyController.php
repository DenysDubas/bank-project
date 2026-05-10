<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CurrencyResource;
use App\Models\Currency;
use Illuminate\Support\Facades\Cache;

class CurrencyController extends Controller
{
    public function index()
    {
        $currencies = Cache::remember('currencies:all', now()->addDay(), function () {
            return Currency::orderBy('code')->get();
        });

        return CurrencyResource::collection($currencies);
    }
}
