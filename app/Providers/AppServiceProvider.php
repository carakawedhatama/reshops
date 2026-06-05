<?php

namespace App\Providers;

use App\Services\PricingService;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PricingService::class);
    }

    public function boot(): void
    {
        Feature::define('instant-payout', fn () => false);
    }
}
