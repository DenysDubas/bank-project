<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\MinFinService;
use App\Services\NbuService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class FetchExchangeRates extends Command
{
    protected $signature   = 'rates:fetch {--source=all : minfin|nbu|all}';
    protected $description = 'Fetch latest exchange rates from MinFin and/or NBU APIs';

    public function __construct(
        private readonly MinFinService $minFin,
        private readonly NbuService $nbu,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $source = $this->option('source');

        if (in_array($source, ['all', 'minfin'])) {
            $this->info('Fetching MinFin rates…');
            $this->minFin->syncRates();
            $this->info('MinFin rates updated.');
        }

        if (in_array($source, ['all', 'nbu'])) {
            $this->info('Fetching NBU rates…');
            $this->nbu->syncRates();
            $this->info('NBU rates updated.');
        }

        // Clear relevant caches
        Cache::flush();

        return self::SUCCESS;
    }
}
