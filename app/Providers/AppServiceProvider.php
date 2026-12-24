<?php

namespace App\Providers;

use App\Models\WebhookLog;
use App\Observers\WebhookLogObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        WebhookLog::observe(WebhookLogObserver::class);
    }
}
