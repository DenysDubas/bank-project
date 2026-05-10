<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\BranchService;
use App\Services\MinFinService;
use App\Services\NbuService;
use App\Services\RateService;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MinFinService::class, fn() => new MinFinService(
            baseUrl: config('services.minfin.base_url', env('MINFIN_API_BASE', 'https://minfin.com.ua/api'))
        ));

        $this->app->singleton(NbuService::class, fn() => new NbuService(
            baseUrl: config('services.nbu.base_url', env('NBU_API_BASE', 'https://bank.gov.ua/NBUStatService/v1/statdirectory'))
        ));

        $this->app->singleton(BranchService::class, fn() => new BranchService(
            baseUrl: config('services.financeua.base_url', env('FINANCEUA_API_BASE', 'https://finance.ua'))
        ));

        $this->app->singleton(RateService::class, RateService::class);
    }

    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });
    }
}
