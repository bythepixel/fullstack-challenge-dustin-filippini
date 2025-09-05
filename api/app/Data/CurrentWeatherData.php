<?php

namespace App\Data;

use Spatie\LaravelData\Data;

class CurrentWeatherData extends Data
{
    public function __construct(
        public float $lat,
        public float $lon,
        public ?string $location,
        public ?string $country,
        public ?float $temp,
        public ?float $feels_like,
        public ?int $weather_id,
        public ?string $weather_main,
        public ?string $weather_description,
        public ?string $weather_icon,
        public ?int $pressure,
        public ?int $humidity,
        public ?int $visibility,
        public ?float $wind_speed,
        public ?int $wind_deg,
        public ?float $wind_gust,
        public ?int $cloudiness,
        public ?int $sunrise,
        public ?int $sunset,
        public ?int $time,
        public ?int $timezone,
        public ?string $error = null,
    ) {}
}
