<?php

return [
    // Can allow switching providers in the future
    'provider' => env('WEATHER_PROVIDER', 'openweather'),

    // imperial (F,MPH, etc.), metric (C, KPH, etc.), or standard (Kelvin, KPH, etc.)
    'units' => env('WEATHER_UNITS', 'imperial'),

    // TTL to cache weather results in seconds
    'ttl' => env('WEATHER_TTL', 600),

    // Configure provider specific settings here
    'openweather' => [
        'api_key' => env('OPENWEATHER_API_KEY'),
    ],

];
