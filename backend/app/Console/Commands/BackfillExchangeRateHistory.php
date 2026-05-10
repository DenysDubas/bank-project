<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Bank;
use App\Models\ExchangeRate;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Generates simulated daily snapshots for the past N days so the UI history chart
 * has data immediately in local/dev environments.
 *
 * Keeps real rows intact and marks generated rows with is_simulated=true.
 */
class BackfillExchangeRateHistory extends Command
{
    protected $signature = 'rates:backfill-history
        {days=60 : How many days back to generate (including today)}
        {--reset : Delete existing simulated rows first}';

    protected $description = 'Backfill simulated daily exchange rate history (dev/demo helper)';

    private const CURRENCIES = ['USD', 'EUR', 'GBP', 'CHF', 'PLN'];

    public function handle(): int
    {
        $days = max(1, (int) $this->argument('days'));

        if ($this->option('reset')) {
            $deleted = ExchangeRate::query()->where('is_simulated', true)->delete();
            $this->info("Deleted {$deleted} simulated rows.");
        }

        $banks = Bank::active()->get(['id', 'slug', 'name']);
        if ($banks->isEmpty()) {
            $this->warn('No banks found. Run migrations + seeders first.');
            return self::FAILURE;
        }

        // Base values: use latest real minfin per bank/currency if present, else fall back to global averages.
        $latestReal = ExchangeRate::query()
            ->where('source', 'minfin')
            ->where('is_simulated', false)
            ->latestPerBankCurrency()
            ->get()
            ->groupBy(fn(ExchangeRate $r) => "{$r->bank_id}:{$r->currency_code}");

        $globalAvg = ExchangeRate::query()
            ->where('source', 'minfin')
            ->where('is_simulated', false)
            ->latestPerBankCurrency()
            ->get()
            ->groupBy('currency_code')
            ->map(fn($rows) => [
                'buy'  => (float) ($rows->whereNotNull('buy')->avg('buy') ?? 0),
                'sell' => (float) ($rows->whereNotNull('sell')->avg('sell') ?? 0),
            ]);

        $now = now();
        $rows = [];

        // Deterministic-ish noise per day so reruns are stable enough for demo.
        for ($i = 0; $i < $days; $i++) {
            $day = $now->copy()->subDays($i)->setTime(12, 0, 0);
            $t = $i / max(1, $days - 1);

            foreach ($banks as $bank) {
                foreach (self::CURRENCIES as $ccy) {
                    $key = "{$bank->id}:{$ccy}";
                    $base = $latestReal->get($key)?->first();

                    $baseBuy  = $base?->buy ?? ($globalAvg[$ccy]['buy'] ?? null);
                    $baseSell = $base?->sell ?? ($globalAvg[$ccy]['sell'] ?? null);

                    if (!$baseBuy && !$baseSell) {
                        continue;
                    }

                    // Random walk + mild trend so chart looks realistic.
                    $drift = (0.015 - 0.03 * $t); // tiny drift back in time
                    $noise = $this->noise($bank->id, $ccy, $day) * 0.08; // +/- ~0.08

                    $buy  = $baseBuy  ? max(0.0001, (float) $baseBuy  + $drift + $noise) : null;
                    $sell = $baseSell ? max(0.0001, (float) $baseSell + $drift + $noise + 0.25) : null;

                    $rows[] = [
                        'bank_id'       => $bank->id,
                        'currency_code' => $ccy,
                        'buy'           => $buy,
                        'sell'          => $sell,
                        'nbu_rate'      => null,
                        'source'        => 'minfin',
                        'is_simulated'  => true,
                        'fetched_at'    => $day,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ];
                }
            }

            // Simulated NBU snapshot (optional, for completeness)
            foreach (self::CURRENCIES as $ccy) {
                $baseNbu = ExchangeRate::query()
                    ->where('source', 'nbu')
                    ->where('currency_code', $ccy)
                    ->where('is_simulated', false)
                    ->orderByDesc('fetched_at')
                    ->value('nbu_rate');

                if (!$baseNbu) {
                    continue;
                }

                $rows[] = [
                    'bank_id'       => null,
                    'currency_code' => $ccy,
                    'buy'           => null,
                    'sell'          => null,
                    'nbu_rate'      => max(0.0001, (float) $baseNbu + $drift + $this->noise(0, $ccy, $day) * 0.03),
                    'source'        => 'nbu',
                    'is_simulated'  => true,
                    'fetched_at'    => $day,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }
        }

        if (empty($rows)) {
            $this->warn('No rows generated. Make sure you ran `php artisan rates:fetch` at least once.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($rows) {
            // Insert in chunks for SQLite.
            foreach (array_chunk($rows, 500) as $chunk) {
                ExchangeRate::query()->insert($chunk);
            }
        });

        Cache::flush();
        $this->info('Backfill complete. Refresh the Statistics page.');

        return self::SUCCESS;
    }

    private function noise(int $bankId, string $ccy, Carbon $day): float
    {
        $seed = crc32($bankId . '|' . $ccy . '|' . $day->toDateString());
        // Map uint32 -> [-1, 1]
        return (($seed / 0xFFFFFFFF) * 2.0) - 1.0;
    }
}

