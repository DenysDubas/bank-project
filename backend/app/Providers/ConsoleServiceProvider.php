<?php

declare(strict_types=1);

namespace App\Providers;

use App\Console\Commands\BackfillExchangeRateHistory;
use Illuminate\Support\ServiceProvider;

class ConsoleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                BackfillExchangeRateHistory::class,
            ]);
        }
    }
}

