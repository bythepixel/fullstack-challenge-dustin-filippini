<?php

namespace Tests\Unit;

use App\Helpers\WeatherCacheHelper;
use Tests\TestCase;

class WeatherCacheHelperTest extends TestCase
{
    /**
     * Test basic cache key format for buildCacheKey method
     */
    public function test_build_cache_key_format(): void
    {
        $key = WeatherCacheHelper::buildCacheKey('current', 40.7128, -74.0060);

        $this->assertEquals('weather:current:40.7128:-74.006', $key);
        $this->assertStringStartsWith('weather:', $key);
        $this->assertStringContainsString(':current:', $key);
        $this->assertStringContainsString(':40.7128:', $key);
        $this->assertStringEndsWith(':-74.006', $key);
    }

    /**
     * Test current weather key format
     */
    public function test_build_current_weather_key_format(): void
    {
        $key = WeatherCacheHelper::buildCurrentWeatherKey(40.7128, -74.0060);

        $this->assertEquals('weather:current:40.7128:-74.006', $key);
        $this->assertStringStartsWith('weather:current:', $key);
    }

    /**
     * Test cache key consistency - same coordinates should produce same keys
     */
    public function test_cache_key_consistency(): void
    {
        $lat = 40.7128;
        $lon = -74.0060;

        // Test multiple calls with same parameters
        $key1 = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $key2 = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $key3 = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);

        $this->assertEquals($key1, $key2);
        $this->assertEquals($key2, $key3);
        $this->assertEquals($key1, $key3);
    }

    /**
     * Test cache key uniqueness - different coordinates should produce different keys
     */
    public function test_cache_key_uniqueness(): void
    {
        $key1 = WeatherCacheHelper::buildCurrentWeatherKey(40.7128, -74.0060); // New York
        $key2 = WeatherCacheHelper::buildCurrentWeatherKey(51.5074, -0.1278);  // London
        $key3 = WeatherCacheHelper::buildCurrentWeatherKey(-33.8688, 151.2093); // Sydney
        $key4 = WeatherCacheHelper::buildCurrentWeatherKey(0.0, 0.0);           // Null Island

        $keys = [$key1, $key2, $key3, $key4];
        $uniqueKeys = array_unique($keys);

        $this->assertCount(4, $uniqueKeys, 'All keys should be unique');
        $this->assertEquals(count($keys), count($uniqueKeys), 'No duplicate keys should exist');
    }

    /**
     * Test coordinate precision handling
     */
    public function test_coordinate_precision_handling(): void
    {
        // Test various precision levels
        $testCases = [
            ['lat' => 40.0, 'lon' => -74.0, 'expected' => 'weather:current:40:-74'],
            ['lat' => 40.7, 'lon' => -74.0, 'expected' => 'weather:current:40.7:-74'],
            ['lat' => 40.71, 'lon' => -74.01, 'expected' => 'weather:current:40.71:-74.01'],
            ['lat' => 40.712, 'lon' => -74.006, 'expected' => 'weather:current:40.712:-74.006'],
            ['lat' => 40.7128, 'lon' => -74.0060, 'expected' => 'weather:current:40.7128:-74.006'],
            ['lat' => 40.71280, 'lon' => -74.00600, 'expected' => 'weather:current:40.7128:-74.006'],
        ];

        foreach ($testCases as $case) {
            $key = WeatherCacheHelper::buildCurrentWeatherKey($case['lat'], $case['lon']);
            $this->assertEquals($case['expected'], $key,
                "Failed for lat: {$case['lat']}, lon: {$case['lon']}");
        }
    }

    /**
     * Test zero coordinates handling
     */
    public function test_zero_coordinates(): void
    {
        $key = WeatherCacheHelper::buildCurrentWeatherKey(0.0, 0.0);

        $this->assertEquals('weather:current:0:0', $key);
        $this->assertStringNotContainsString(':-0', $key); // Should not have negative zero
    }

    /**
     * Test negative coordinates handling
     */
    public function test_negative_coordinates(): void
    {
        $testCases = [
            ['lat' => -40.7128, 'lon' => 74.0060, 'expected' => 'weather:current:-40.7128:74.006'],   // Negative lat
            ['lat' => 40.7128, 'lon' => -74.0060, 'expected' => 'weather:current:40.7128:-74.006'],   // Negative lon
            ['lat' => -40.7128, 'lon' => -74.0060, 'expected' => 'weather:current:-40.7128:-74.006'], // Both negative
            ['lat' => -0.1, 'lon' => 0.1, 'expected' => 'weather:current:-0.1:0.1'],                 // Negative near zero
        ];

        foreach ($testCases as $case) {
            $key = WeatherCacheHelper::buildCurrentWeatherKey($case['lat'], $case['lon']);
            $this->assertEquals($case['expected'], $key,
                "Failed for lat: {$case['lat']}, lon: {$case['lon']}");
        }
    }

    /**
     * Test extreme coordinate values
     */
    public function test_extreme_coordinate_values(): void
    {
        $testCases = [
            ['lat' => 90.0, 'lon' => 180.0, 'desc' => 'Maximum valid coordinates'],
            ['lat' => -90.0, 'lon' => -180.0, 'desc' => 'Minimum valid coordinates'],
            ['lat' => 89.9999, 'lon' => 179.9999, 'desc' => 'Near maximum coordinates'],
            ['lat' => -89.9999, 'lon' => -179.9999, 'desc' => 'Near minimum coordinates'],
        ];

        foreach ($testCases as $case) {
            $key = WeatherCacheHelper::buildCurrentWeatherKey($case['lat'], $case['lon']);

            // Key should be properly formatted
            $this->assertStringStartsWith('weather:current:', $key, $case['desc']);
            $this->assertStringContainsString((string)$case['lat'], $key, $case['desc']);
            $this->assertStringContainsString((string)$case['lon'], $key, $case['desc']);

            // Should not contain invalid characters
            $this->assertStringNotContainsString(' ', $key, 'Key should not contain spaces');
            $this->assertStringNotContainsString("\n", $key, 'Key should not contain newlines');
            $this->assertStringNotContainsString("\t", $key, 'Key should not contain tabs');
        }
    }

    /**
     * Test very precise coordinates (many decimal places)
     */
    public function test_high_precision_coordinates(): void
    {
        $lat = 40.71280123456789;
        $lon = -74.00600987654321;

        $key = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);

        // PHP should handle the precision naturally
        $expectedKey = "weather:current:{$lat}:{$lon}";
        $this->assertEquals($expectedKey, $key);

        // Key should still be well-formed
        $this->assertStringStartsWith('weather:current:', $key);

        // PHP may truncate precision, so check for the base numbers
        $this->assertStringContainsString('40.7128', $key);
        $this->assertStringContainsString('-74.0060', $key);

        // Verify the actual string representation of the floats
        $this->assertStringContainsString((string)$lat, $key);
        $this->assertStringContainsString((string)$lon, $key);
    }

    /**
     * Test different weather types with buildCacheKey
     */
    public function test_different_weather_types(): void
    {
        $lat = 40.7128;
        $lon = -74.0060;

        $testTypes = [
            'current',
            'forecast',
            'historical',
            'alerts',
            'radar',
            'satellite'
        ];

        $keys = [];
        foreach ($testTypes as $type) {
            $key = WeatherCacheHelper::buildCacheKey($type, $lat, $lon);
            $keys[] = $key;

            // Verify format
            $expectedKey = "weather:{$type}:{$lat}:{$lon}";
            $this->assertEquals($expectedKey, $key);
            $this->assertStringStartsWith("weather:{$type}:", $key);
        }

        // All keys should be unique
        $this->assertCount(count($testTypes), array_unique($keys), 'All type-based keys should be unique');
    }

    /**
     * Test that specialized methods use the generic buildCacheKey method
     */
    public function test_specialized_methods_use_generic_method(): void
    {
        $lat = 40.7128;
        $lon = -74.0060;

        // Test current weather key
        $currentKey1 = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $currentKey2 = WeatherCacheHelper::buildCacheKey('current', $lat, $lon);
        $this->assertEquals($currentKey1, $currentKey2, 'Current weather methods should produce same result');

        // Test that the generic method can be used for other types
        $forecastKey = WeatherCacheHelper::buildCacheKey('forecast', $lat, $lon);
        $this->assertEquals('weather:forecast:40.7128:-74.006', $forecastKey);
        
        // Verify they produce different results for different types
        $this->assertNotEquals($currentKey1, $forecastKey, 'Different types should produce different keys');
    }

    /**
     * Test cache key length and format for various coordinate combinations
     */
    public function test_cache_key_properties(): void
    {
        $testCases = [
            ['lat' => 0.0, 'lon' => 0.0],
            ['lat' => 40.7128, 'lon' => -74.0060],
            ['lat' => -33.8688, 'lon' => 151.2093],
            ['lat' => 90.0, 'lon' => 180.0],
            ['lat' => -90.0, 'lon' => -180.0],
        ];

        foreach ($testCases as $coords) {
            $key = WeatherCacheHelper::buildCurrentWeatherKey($coords['lat'], $coords['lon']);

            // Key should have reasonable length (not too short, not too long)
            $this->assertGreaterThan(10, strlen($key), 'Key should be longer than 10 characters');
            $this->assertLessThan(100, strlen($key), 'Key should be shorter than 100 characters');

            // Key should contain exactly 3 colons (weather:type:lat:lon)
            $this->assertEquals(3, substr_count($key, ':'), 'Key should contain exactly 3 colons');

            // Key should not contain spaces or other problematic characters
            $this->assertMatchesRegularExpression('/^[a-zA-Z0-9:.-]+$/', $key,
                'Key should only contain alphanumeric characters, colons, dots, and hyphens');
        }
    }

    /**
     * Test real-world coordinate examples
     */
    public function test_real_world_coordinates(): void
    {
        $realWorldLocations = [
            ['name' => 'New York', 'lat' => 40.7128, 'lon' => -74.0060],
            ['name' => 'London', 'lat' => 51.5074, 'lon' => -0.1278],
            ['name' => 'Tokyo', 'lat' => 35.6762, 'lon' => 139.6503],
            ['name' => 'Sydney', 'lat' => -33.8688, 'lon' => 151.2093],
            ['name' => 'São Paulo', 'lat' => -23.5505, 'lon' => -46.6333],
            ['name' => 'Cairo', 'lat' => 30.0444, 'lon' => 31.2357],
            ['name' => 'Reykjavik', 'lat' => 64.1466, 'lon' => -21.9426],
        ];

        $keys = [];
        foreach ($realWorldLocations as $location) {
            $key = WeatherCacheHelper::buildCurrentWeatherKey($location['lat'], $location['lon']);
            $keys[$location['name']] = $key;

            // Verify key format
            $this->assertStringStartsWith('weather:current:', $key, "Key for {$location['name']}");
            $this->assertStringContainsString((string)$location['lat'], $key, "Latitude for {$location['name']}");
            $this->assertStringContainsString((string)$location['lon'], $key, "Longitude for {$location['name']}");
        }

        // All keys should be unique
        $this->assertCount(count($realWorldLocations), array_unique($keys), 'All real-world location keys should be unique');
    }

    /**
     * Test edge case with very small decimal values
     */
    public function test_small_decimal_values(): void
    {
        $testCases = [
            ['lat' => 0.0001, 'lon' => 0.0001],
            ['lat' => -0.0001, 'lon' => -0.0001],
            ['lat' => 0.000001, 'lon' => 0.000001],
            ['lat' => 1e-10, 'lon' => 1e-10],
        ];

        foreach ($testCases as $coords) {
            $key = WeatherCacheHelper::buildCurrentWeatherKey($coords['lat'], $coords['lon']);

            // Should still produce valid keys
            $this->assertStringStartsWith('weather:current:', $key);
            $this->assertNotEmpty($key);

            // Should contain the coordinate values in some form
            $this->assertStringContainsString(':', $key);
        }
    }
}
