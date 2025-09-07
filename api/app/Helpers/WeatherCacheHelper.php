<?php

namespace App\Helpers;

class WeatherCacheHelper
{
    /**
     * Build a cache key for weather data
     *
     * @param string $type The type of weather data (current, forecast, etc.)
     * @param float $latitude The latitude coordinate
     * @param float $longitude The longitude coordinate
     * @return string The formatted cache key
     */
    public static function buildCacheKey(string $type, float $latitude, float $longitude): string
    {
        return "weather:{$type}:{$latitude}:{$longitude}";
    }

    /**
     * Build a cache key for current weather data
     *
     * @param float $latitude The latitude coordinate
     * @param float $longitude The longitude coordinate
     * @return string The formatted cache key
     */
    public static function buildCurrentWeatherKey(float $latitude, float $longitude): string
    {
        return self::buildCacheKey('current', $latitude, $longitude);
    }

    /**
     * Build a cache key for forecast weather data
     *
     * @param float $latitude The latitude coordinate
     * @param float $longitude The longitude coordinate
     * @return string The formatted cache key
     */
    public static function buildForecastWeatherKey(float $latitude, float $longitude): string
    {
        return self::buildCacheKey('forecast', $latitude, $longitude);
    }
}