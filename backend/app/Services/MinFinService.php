<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bank;
use App\Models\ExchangeRate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MinFinService
{
    private const CURRENCIES = ['usd', 'eur', 'gbp', 'chf', 'pln'];

    public function __construct(private readonly string $baseUrl)
    {
    }

    /** Fetch & persist latest rates for all configured currencies */
    public function syncRates(): void
    {
        $banks     = Bank::active()->pluck('id', 'slug');
        $banksBySlug = $banks->all();
        $fetchedAt = now();

        foreach (self::CURRENCIES as $currency) {
            $items = $this->fetchRatesForCurrency($currency);
            foreach ($items as $item) {
                $slug   = $this->resolveSlug($item);
                $bankId = $slug !== null ? ($banksBySlug[$slug] ?? null) : null;

                if (!$bankId) {
                    continue;
                }

                $rates = $this->resolveBidAsk($item);
                if ($rates === null) {
                    continue;
                }

                ExchangeRate::create([
                    'bank_id'       => $bankId,
                    'currency_code' => strtoupper($currency),
                    'buy'           => $rates['buy'],
                    'sell'          => $rates['sell'],
                    'source'        => 'minfin',
                    'fetched_at'    => $fetchedAt,
                ]);
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchRatesForCurrency(string $currency): array
    {
        $all       = [];
        $page      = 1;

        try {
            while ($page >= 1 && $page <= 30) {
                $response = Http::timeout(20)->get(
                    "{$this->baseUrl}/currency/rates/banks/{$currency}",
                    ['cpp' => 100, 'page' => $page]
                );

                if (!$response->successful()) {
                    Log::warning('MinFin API failed', ['currency' => $currency, 'status' => $response->status()]);
                    break;
                }

                $batch = $response->json('data', []);
                if (!is_array($batch)) {
                    break;
                }

                foreach ($batch as $row) {
                    if (is_array($row)) {
                        $all[] = $row;
                    }
                }

                $meta = $response->json('meta', []);
                $next = isset($meta['next']) ? (int) $meta['next'] : null;
                if ($next === null || $next <= $page) {
                    break;
                }
                $page = $next;
            }
        } catch (\Throwable $e) {
            Log::error("MinFin sync failed for {$currency}: {$e->getMessage()}");
        }

        return $all;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function resolveSlug(array $item): ?string
    {
        if (isset($item['org']['slug']) && is_string($item['org']['slug'])) {
            return $item['org']['slug'];
        }

        if (isset($item['slug']) && is_string($item['slug'])) {
            return $item['slug'];
        }

        return null;
    }

    /**
     * MinFin: курси в cash | card як bid (купівля) / ask (продаж).
     *
     * @param  array<string, mixed>  $item
     * @return array{buy: ?float, sell: ?float}|null
     */
    private function resolveBidAsk(array $item): ?array
    {
        $cash = $item['cash'] ?? null;
        $card = $item['card'] ?? null;

        foreach ([$cash, $card] as $seg) {
            if (!is_array($seg)) {
                continue;
            }

            $buy  = $this->parseRate($seg['bid'] ?? null);
            $sell = $this->parseRate($seg['ask'] ?? null);
            if ($buy !== null || $sell !== null) {
                return ['buy' => $buy, 'sell' => $sell];
            }
        }

        if (isset($item['buy']) || isset($item['sell'])) {
            return [
                'buy'  => $this->parseRate($item['buy'] ?? null),
                'sell' => $this->parseRate($item['sell'] ?? null),
            ];
        }

        return null;
    }

    private function parseRate(mixed $value): ?float
    {
        if ($value === null || $value === '' || $value === '-') {
            return null;
        }

        $n = (float) str_replace(',', '.', (string) $value);
        if ($n <= 0) {
            return null;
        }

        return $n;
    }
}
