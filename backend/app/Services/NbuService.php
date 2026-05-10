<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ExchangeRate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NbuService
{
    private const CURRENCIES = ['USD', 'EUR', 'GBP', 'CHF', 'PLN'];

    public function __construct(private readonly string $baseUrl)
    {
    }

    /** Fetch & persist latest NBU official rates */
    public function syncRates(): void
    {
        try {
            $response = Http::timeout(15)->get("{$this->baseUrl}/exchange?json");

            if (!$response->successful()) {
                Log::warning('NBU API request failed', ['status' => $response->status()]);
                return;
            }

            $fetchedAt = now();
            $rates     = collect($response->json())
                ->whereIn('cc', self::CURRENCIES)
                ->keyBy('cc');

            foreach ($rates as $code => $item) {
                ExchangeRate::create([
                    'bank_id'       => null,
                    'currency_code' => $code,
                    'buy'           => null,
                    'sell'          => null,
                    'nbu_rate'      => (float) ($item['rate'] ?? 0),
                    'source'        => 'nbu',
                    'fetched_at'    => $fetchedAt,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error("NBU sync failed: {$e->getMessage()}");
        }
    }
}
