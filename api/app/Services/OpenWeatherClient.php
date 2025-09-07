<?php

namespace App\Services;

use App\Data\CurrentWeatherData;
use Cmfcmf\OpenWeatherMap;
use Cmfcmf\OpenWeatherMap\Exception as OWMException;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use stdClass;

class OpenWeatherClient implements WeatherClient
{
    private string $apiKey;
    private string $units;

    public function __construct() {
        $this->apiKey = config('weather.openweather.api_key');
        $this->units = config('weather.units');
    }

    /**
     * Create OpenWeatherMap client
     *
     * @return OpenWeatherMap
     */
    private function createOpenWeatherMapClient(): OpenWeatherMap
    {
        return new OpenWeatherMap($this->apiKey, new Client(), new HttpFactory());
    }

    /**
     * Get Raw Weather Data from API
     *
     * @param float $lat
     * @param float $lon
     * @return stdClass|string
     */
    public function getCurrentRaw(float $lat, float $lon): stdClass|string
    {
        $owm = $this->createOpenWeatherMapClient();
        try {
            return json_decode($owm->getRawWeatherData(['lat' => $lat, 'lon' => $lon], $this->units, 'en', null, 'json'));
        } catch (OWMException $e) {
            // OpenWeatherMap Exception
            return $e->getMessage();
        } catch (\Exception $e) {
            // General Exception
            return $e->getMessage();
        }
    }

    /**
     * Get current weather by latitude and longitude
     *
     * @param float $lat
     * @param float $lon
     * @return CurrentWeatherData
     */
    public function getCurrentByLatLon(float $lat, float $lon): CurrentWeatherData
    {
        $raw = $this->getCurrentRaw($lat, $lon);

        if (is_string($raw)) {
            // Handle error
            return CurrentWeatherData::from([
                'lat' => $lat,
                'lon' => $lon,
                'error' => $raw,
            ]);
        }

        return CurrentWeatherData::from([
            'lat' => $lat,
            'lon' => $lon,
            'location' => $raw->name ?? null,
            'country' => $raw->sys->country ?? null,
            'temp' => $raw->main->temp ?? null,
            'weather_id' => $raw->weather[0]->id ?? null,
            'weather_main' => $raw->weather[0]->main ?? null,
            'weather_description' => $raw->weather[0]->description ?? null,
            'weather_icon' => $raw->weather[0]->icon ?? null,
            'feels_like' => $raw->main->feels_like ?? null,
            'pressure' => $raw->main->pressure ?? null,
            'humidity' => $raw->main->humidity ?? null,
            'visibility' => $raw->visibility ?? null,
            'wind_speed' => $raw->wind->speed ?? null,
            'wind_deg' => $raw->wind->deg ?? null,
            'wind_gust' => $raw->wind->gust ?? null,
            'cloudiness' => $raw->clouds->all ?? null,
            'sunrise' => $raw->sys->sunrise ?? null,
            'sunset' => $raw->sys->sunset ?? null,
            'time' => $raw->dt ?? null,
            'timezone' => $raw->timezone ?? null,
        ]);
    }
}
