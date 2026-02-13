<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use App\Services\MinioService;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
         $this->app->singleton(MinioService::class, fn () => new MinioService());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Fuerza https fuera de local (Azure suele ir detrás de proxy)
        if (config('app.env') !== 'local') {
            URL::forceScheme('https');
        }
    }
}
