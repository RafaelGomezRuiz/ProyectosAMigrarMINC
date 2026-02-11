<?php

namespace App\Providers;

use App\Models\Progress;
use App\Policies\ProgressPolicy;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */

    protected $policies = [
        Progress::class => ProgressPolicy::class,
    ];
    public function register(): void
    {
        //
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
