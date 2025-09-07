<?php

namespace App\Services;

use App\Data\CurrentWeatherData;
use App\Helpers\WeatherCacheHelper;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

class CachedWeatherClient implements WeatherClient
{
    public function __construct(
        private WeatherClient $weatherClient,
        private CacheRepository $cache,
        private int $cacheTtl = 600 // 10 minutes in seconds
    ) {}

    /**
     * Get current weather by latitude and longitude
     *
     * @param float $lat
     * @param float $lon
     * @return CurrentWeatherData
     */
    public function getCurrentByLatLon(float $lat, float $lon): CurrentWeatherData
    {
        $cacheKey = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);

        $result = $this->cache->remember(
            $cacheKey,
            $this->cacheTtl,
            fn(): CurrentWeatherData => $this->weatherClient->getCurrentByLatLon($lat, $lon)
        );

        // Ensure we always return CurrentWeatherData, fetches fresh if corrupted
        if (!$result instanceof CurrentWeatherData) {
            return $this->weatherClient->getCurrentByLatLon($lat, $lon);
        }

        return $result;
    }
}
