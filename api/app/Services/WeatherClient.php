<?php

namespace App\Services;

use App\Data\CurrentWeatherData;

class WeatherClient
{
    public function getCurrentRaw(float $lat, float $lon): array {}

    /**
     * Get current weather by latitude and longitude
     *
     * @param float $lat
     * @param float $lon
     * @return CurrentWeatherData
     */
    public function getCurrentByLatLon(float $lat, float $lon): CurrentWeatherData {}

    /**
     * Get current weather by city name
     * TODO: Implement using OpenWeatherMap (or other) Geocoding API
     *
     * @param string $city
     * @return CurrentWeatherData
     */
    public function getCurrentByCity(string $city): CurrentWeatherData {}
}
