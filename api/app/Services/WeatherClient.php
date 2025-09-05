<?php

namespace App\Services;

use App\Data\CurrentWeatherData;

interface WeatherClient
{
    /**
     * Get current weather by latitude and longitude
     *
     * @param float $lat
     * @param float $lon
     * @return CurrentWeatherData
     */
    public function getCurrentByLatLon(float $lat, float $lon): CurrentWeatherData;

    /**
     * TODO: Implement getCurrentByCity method using OpenWeatherMap (or other) Geocoding API
     * TODO: Implement getCurrentByZipCode method using OpenWeatherMap (or other) Geocoding API
     */
}
