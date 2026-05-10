<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ExchangeRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class RateService
{
    private const CURRENCIES = ['USD', 'EUR', 'GBP', 'CHF', 'PLN'];

    /** Latest rates per bank/currency with optional filters */
    public function getLatest(array $bankIds = [], array $currencies = []): Collection
    {
        return ExchangeRate::query()
            ->where('source', 'minfin')
            ->latestPerBankCurrency()
            ->forBanks($bankIds)
            ->forCurrencies($currencies ?: self::CURRENCIES)
            ->with('bank')
            ->orderBy('currency_code')
            ->get();
    }

    /** Latest NBU rates + computed average across banks per currency */
    public function getNbuAndAverage(): Collection
    {
        $nbu = ExchangeRate::query()
            ->where('source', 'nbu')
            ->latestPerBankCurrency()
            ->forCurrencies(self::CURRENCIES)
            ->get()
            ->keyBy('currency_code');

        $bankAverages = ExchangeRate::query()
            ->where('source', 'minfin')
            ->latestPerBankCurrency()
            ->forCurrencies(self::CURRENCIES)
            ->get()
            ->groupBy('currency_code')
            ->map(fn(Collection $rates) => [
                'avg_buy'  => round($rates->whereNotNull('buy')->avg('buy') ?? 0, 4),
                'avg_sell' => round($rates->whereNotNull('sell')->avg('sell') ?? 0, 4),
            ]);

        return collect(self::CURRENCIES)->map(fn(string $code) => [
            'currency_code' => $code,
            'nbu_rate'      => $nbu->get($code)?->nbu_rate,
            'avg_buy'       => $bankAverages->get($code)['avg_buy'] ?? null,
            'avg_sell'      => $bankAverages->get($code)['avg_sell'] ?? null,
        ]);
    }

    /** Historical rates for a currency over a period, grouped by day */
    public function getHistory(string $currency, Carbon $from, Carbon $to): Collection
    {
        return ExchangeRate::query()
            ->where('currency_code', strtoupper($currency))
            ->where('source', 'minfin')
            ->whereNotNull('bank_id')
            ->whereBetween('fetched_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get()
            ->groupBy(fn($r) => $r->fetched_at->format('Y-m-d'))
            ->map(fn(Collection $dayRates, string $date) => [
                'date'     => $date,
                'avg_buy'  => round($dayRates->whereNotNull('buy')->avg('buy') ?? 0, 4),
                'avg_sell' => round($dayRates->whereNotNull('sell')->avg('sell') ?? 0, 4),
                'min_buy'  => $dayRates->whereNotNull('buy')->min('buy'),
                'max_sell' => $dayRates->whereNotNull('sell')->max('sell'),
            ])
            ->sortKeys()
            ->values();
    }
}
