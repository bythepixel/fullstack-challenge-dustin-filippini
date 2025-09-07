<?php

namespace App\Services;

use App\Data\CurrentWeatherData;
use App\Helpers\WeatherCacheHelper;
use App\Jobs\RefreshWeatherCacheJob;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

class CachedWeatherClient implements WeatherClient
{
    public function __construct(
        private WeatherClient $weatherClient,
        private CacheRepository $cache,
        private int $cacheTtl = 600 // 10 minutes in seconds
    ) {}

    /**
     * Get current weather by latitude and longitude with stale-while-revalidate
     *
     * @param float $lat
     * @param float $lon
     * @return CurrentWeatherData
     */
    public function getCurrentByLatLon(float $lat, float $lon): CurrentWeatherData
    {
        $cacheKey = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $timestampKey = $cacheKey . '_timestamp';
        
        $cachedData = $this->cache->get($cacheKey);
        $timestamp = $this->cache->get($timestampKey);
        
        // If we have cached data
        if ($cachedData instanceof CurrentWeatherData) {
            $dataAge = $timestamp ? abs(now()->diffInSeconds($timestamp)) : PHP_INT_MAX;
            
            // Data is fresh (< 10 minutes) - return immediately
            if ($dataAge < $this->cacheTtl) {
                return $cachedData;
            }
            
            // Data is stale but exists - return it and trigger background refresh
            $this->triggerBackgroundRefresh($lat, $lon, $cacheKey, $timestampKey);
            return $cachedData; // Return stale data immediately
        }
        
        // No cached data - fetch synchronously
        return $this->fetchAndCache($lat, $lon, $cacheKey, $timestampKey);
    }

    /**
     * Trigger background refresh if not already in progress
     *
     * @param float $lat
     * @param float $lon
     * @param string $cacheKey
     * @param string $timestampKey
     * @return void
     */
    private function triggerBackgroundRefresh(float $lat, float $lon, string $cacheKey, string $timestampKey): void
    {
        $lockKey = $cacheKey . '_refreshing';
        
        // Only trigger if not already refreshing
        if (!$this->cache->has($lockKey)) {
            // Set refresh lock for 5 minutes
            $this->cache->put($lockKey, true, 300);
            
            // Dispatch background job
            RefreshWeatherCacheJob::dispatch($lat, $lon, $cacheKey, $timestampKey, $lockKey);
        }
    }

    /**
     * Fetch fresh data and cache it
     *
     * @param float $lat
     * @param float $lon
     * @param string $cacheKey
     * @param string $timestampKey
     * @return CurrentWeatherData
     */
    private function fetchAndCache(float $lat, float $lon, string $cacheKey, string $timestampKey): CurrentWeatherData
    {
        $weatherData = $this->weatherClient->getCurrentByLatLon($lat, $lon);
        
        // Cache for 1 hour (longer than fresh threshold for stale serving)
        $this->cache->put($cacheKey, $weatherData, 3600);
        $this->cache->put($timestampKey, now(), 3600);
        
        return $weatherData;
    }
}
