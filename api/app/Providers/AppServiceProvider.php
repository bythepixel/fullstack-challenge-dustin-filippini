<?php

namespace App\Providers;

use App\Services\CachedWeatherClient;
use App\Services\OpenWeatherClient;
use App\Services\WeatherClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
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

        // Bind the concrete weather client implementation
        switch ($weatherProvider) {
            case 'openweather':
            default:
                $concreteClient = OpenWeatherClient::class;
        }

        // Bind WeatherClient to CachedWeatherClient decorator
        $this->app->bind(WeatherClient::class, function ($app) use ($concreteClient) {
            $weatherClient = $app->make($concreteClient);
            $cache = $app->make(CacheRepository::class);
            $cacheTtl = config('weather.ttl', 600);

            return new CachedWeatherClient($weatherClient, $cache, $cacheTtl);
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        //
    }
}
