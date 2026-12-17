<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Database\Eloquent\Model;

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
    // public function boot(): void
    // {
    //     Vite::prefetch(concurrency: 3);
    // }
    public function boot(): void
{
    Model::preventLazyLoading(! app()->isProduction());

    RateLimiter::for('assistant', function (Request $request) {
        $key = $request->user()?->id ?? $request->ip();

        return [
            Limit::perMinute(8)->by("assistant-min:{$key}"),
            Limit::perDay(100)->by("assistant-day:{$key}"),
        ];
    });
}
    
}