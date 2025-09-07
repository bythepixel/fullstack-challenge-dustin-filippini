<?php

namespace App\Jobs;

use App\Services\WeatherClient;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RefreshWeatherCacheJob implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 2;

    /**
     * The maximum number of seconds the job can run before timing out.
     */
    public int $timeout = 60;

    public function __construct(
        private float $latitude,
        private float $longitude,
        private string $cacheKey,
        private string $timestampKey,
        private string $lockKey
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::debug("Refreshing weather cache for coordinates: {$this->latitude}, {$this->longitude}");

            $weatherClient = app(WeatherClient::class);
            $cache = app(CacheRepository::class);

            // Fetch fresh weather data directly from the underlying client
            // We need to get the concrete client to avoid infinite recursion
            $concreteClient = $weatherClient;
            if ($weatherClient instanceof \App\Services\CachedWeatherClient) {
                $reflection = new \ReflectionClass($weatherClient);
                $property = $reflection->getProperty('weatherClient');
                $property->setAccessible(true);
                $concreteClient = $property->getValue($weatherClient);
            }

            $freshWeather = $concreteClient->getCurrentByLatLon($this->latitude, $this->longitude);

            // Update cache with fresh data (store for 1 hour)
            $cache->put($this->cacheKey, $freshWeather, 3600);
            $cache->put($this->timestampKey, now(), 3600);

            Log::debug("Successfully refreshed weather cache for coordinates: {$this->latitude}, {$this->longitude}");

        } catch (\Exception $e) {
            Log::warning("Failed to refresh weather cache for coordinates {$this->latitude}, {$this->longitude}: {$e->getMessage()}");
            
            // Don't fail the job completely, just log the error
            // The stale data will continue to be served
        } finally {
            // Always release the lock
            app(CacheRepository::class)->forget($this->lockKey);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('RefreshWeatherCacheJob failed', [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'cache_key' => $this->cacheKey,
            'exception' => $exception->getMessage()
        ]);

        // Release the lock on failure
        app(CacheRepository::class)->forget($this->lockKey);
    }
}