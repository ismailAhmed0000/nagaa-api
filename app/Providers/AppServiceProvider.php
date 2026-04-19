<?php

namespace App\Providers;

use App\Models\IntegrationClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('external-api', function (Request $request) {
            $keyId = (string) $request->header('X-Client-Key', 'guest');
            $client = IntegrationClient::query()->where('key_id', $keyId)->first();
            $perMinute = $client?->rate_limit_per_minute ?? 60;

            return [Limit::perMinute($perMinute)->by($keyId)];
        });
    }
}
