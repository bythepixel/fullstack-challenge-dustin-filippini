<?php

namespace App\Providers;

use App\Services\OpenWeatherClient;
use App\Services\WeatherClient;
use Illuminate\Cache\RateLimiting\Limit;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        $weatherProvider = config('weather.provider');
        switch ($weatherProvider) {
            case 'openweather':
            default:
                $this->app->bind(WeatherClient::class, OpenWeatherClient::class);
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        RateLimiter::for('users-weather', fn($r) =>
            Limit::perMinute(60)->by($r->user()?->id ?? $r->ip())
        );
        RateLimiter::for('user-weather', fn($r) =>
            Limit::perMinute(60)->by(($r->user()?->id ?? $r->ip()).'|user:'.$r->route('id'))
        );
    }
}
