<?php

namespace App\Services;

use App\Data\CurrentWeatherData;
use Cmfcmf\OpenWeatherMap;
use Cmfcmf\OpenWeatherMap\Exception as OWMException;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;

class OpenWeatherClient implements WeatherClient
{
    private string $apiKey;
    private string $units;
    private int $ttl;

    public function __construct() {
        $this->apiKey = config('weather.openweather.api_key');
        $this->units = config('weather.units');
        $this->ttl = config('weather.ttl', 600);
    }

    /**
     * Create OpenWeatherMap client
     *
     * @return OpenWeatherMap
     */
    private function createOpenWeatherMapClient(): OpenWeatherMap
    {
        return new OpenWeatherMap($this->apiKey, new Client(), new HttpFactory(), app('cache.psr6'), $this->ttl);
    }

    /**
     * Get Raw Weather Data from API
     *
     * @param float $lat
     * @param float $lon
     * @return string|OpenWeatherMap\CurrentWeather
     */
    public function getCurrentRaw(float $lat, float $lon): string|OpenWeatherMap\CurrentWeather
    {
        $owm = $this->createOpenWeatherMapClient();
        try {
            return $owm->getRawWeatherData(['lat' => $lat, 'lon' => $lon], $this->units, 'en', null, 'json');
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
        $json = $this->getCurrentRaw($lat, $lon);
        $data = json_decode($json);

        if (is_string($data)) {
            return CurrentWeatherData::from([
                'lat' => $lat,
                'lon' => $lon,
                'error' => $data,
                ]);
        }

        if (isset($data->cod) && $data->cod !== 200) {
            return CurrentWeatherData::from([
                'lat' => $lat,
                'lon' => $lon,
                'error' => 'Error Fetching Data: ' . $data->cod,
            ]);
        }

        return CurrentWeatherData::from([
            'lat' => $lat,
            'lon' => $lon,
            'location' => $data->name ?? null,
            'country' => $data->sys->country ?? null,
            'temp' => $data->main->temp ?? null,
            'weather_id' => $data->weather[0]->id ?? null,
            'weather_main' => $data->weather[0]->main ?? null,
            'weather_description' => $data->weather[0]->description ?? null,
            'weather_icon' => $data->weather[0]->icon ?? null,
            'feels_like' => $data->main->feels_like ?? null,
            'pressure' => $data->main->pressure ?? null,
            'humidity' => $data->main->humidity ?? null,
            'visibility' => $data->visibility ?? null,
            'wind_speed' => $data->wind->speed ?? null,
            'wind_deg' => $data->wind->deg ?? null,
            'wind_gust' => $data->wind->gust ?? null,
            'cloudiness' => $data->clouds->all ?? null,
            'sunrise' => $data->sys->sunrise ?? null,
            'sunset' => $data->sys->sunset ?? null,
            'time' => $data->dt ?? null,
            'timezone' => $data->timezone ?? null,
        ]);
    }
}
