<?php

namespace App\Providers;

use App\Services\Billing\PaymentGateway;
use App\Services\Billing\SimulatedGateway;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, SimulatedGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! ! function_exists('date_default_timezone_set')) {
            date_default_timezone_set('Asia/Jakarta');
        }

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
