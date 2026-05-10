<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RatesFilterRequest;
use App\Http\Requests\RatesHistoryRequest;
use App\Http\Resources\ExchangeRateResource;
use App\Http\Resources\NbuRateResource;
use App\Models\Bank;
use App\Services\RateService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class RateController extends Controller
{
    public function __construct(private readonly RateService $rateService)
    {
    }

    public function index(RatesFilterRequest $request)
    {
        $bankSlugs  = $request->validated('banks', []);
        $currencies = $request->validated('currencies', []);

        $bankIds = empty($bankSlugs)
            ? []
            : Bank::whereIn('slug', $bankSlugs)->pluck('id')->toArray();

        $cacheKey = 'rates:' . md5(implode(',', $bankIds) . implode(',', $currencies));

        $rates = Cache::remember($cacheKey, now()->addMinutes((int) config('app.rates_cache_ttl', 30)), function () use ($bankIds, $currencies) {
            return $this->rateService->getLatest($bankIds, $currencies);
        });

        return ExchangeRateResource::collection($rates);
    }

    public function nbu()
    {
        $data = Cache::remember('rates:nbu_and_avg', now()->addMinutes(30), function () {
            return $this->rateService->getNbuAndAverage();
        });

        return NbuRateResource::collection($data);
    }

    public function history(RatesHistoryRequest $request)
    {
        $validated = $request->validated();
        $from      = Carbon::parse($validated['from']);
        $to        = Carbon::parse($validated['to']);

        $currency  = strtoupper($validated['currency']);
        $cacheKey  = "rates:history:{$currency}:{$validated['from']}:{$validated['to']}";

        $history = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($validated, $from, $to) {
            return $this->rateService
                ->getHistory($validated['currency'], $from, $to)
                ->values()
                ->all();
        });

        $meta = [
            'currency'                   => $currency,
            'requested_from'             => $validated['from'],
            'requested_to'               => $validated['to'],
            'calendar_days_with_data'    => count($history),
        ];

        return response()->json([
            'meta' => $meta,
            'data' => $history,
        ]);
    }
}
