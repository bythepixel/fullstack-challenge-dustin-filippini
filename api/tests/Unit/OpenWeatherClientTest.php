<?php

namespace Tests\Unit;

use App\Data\CurrentWeatherData;
use App\Services\OpenWeatherClient;
use Tests\TestCase;

class OpenWeatherClientTest extends TestCase
{
    protected OpenWeatherClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Set test configuration
        config(['weather.openweather.api_key' => 'test-api-key-12345']);
        config(['weather.units' => 'metric']);
        
        $this->client = new OpenWeatherClient();
    }

    /**
     * Test client instantiation and configuration
     */
    public function test_client_instantiation_and_configuration(): void
    {
        $client = new OpenWeatherClient();
        $this->assertInstanceOf(OpenWeatherClient::class, $client);
        
        // Test with different configuration
        config(['weather.openweather.api_key' => 'different-key']);
        config(['weather.units' => 'imperial']);
        
        $client2 = new OpenWeatherClient();
        $this->assertInstanceOf(OpenWeatherClient::class, $client2);
    }

    /**
     * Test that getCurrentByLatLon returns CurrentWeatherData instance
     */
    public function test_get_current_by_lat_lon_returns_current_weather_data(): void
    {
        // This test will make actual API calls, but with invalid API key it should return error data
        config(['weather.openweather.api_key' => 'invalid-key-for-testing']);
        
        $client = new OpenWeatherClient();
        $result = $client->getCurrentByLatLon(40.7128, -74.0060);
        
        $this->assertInstanceOf(CurrentWeatherData::class, $result);
        $this->assertEquals(40.7128, $result->lat);
        $this->assertEquals(-74.0060, $result->lon);
        
        // With invalid API key, should have an error
        $this->assertNotNull($result->error);
        $this->assertIsString($result->error);
    }

    /**
     * Test getCurrentRaw method returns proper data types
     */
    public function test_get_current_raw_returns_expected_types(): void
    {
        // With invalid API key, should return error message string
        config(['weather.openweather.api_key' => 'invalid-key-for-testing']);
        
        $client = new OpenWeatherClient();
        $result = $client->getCurrentRaw(40.7128, -74.0060);
        
        $this->assertTrue(is_string($result) || is_object($result));
        
        if (is_string($result)) {
            // Should be an error message
            $this->assertNotEmpty($result);
        } else {
            // Should be stdClass object
            $this->assertInstanceOf(\stdClass::class, $result);
        }
    }

    /**
     * Test coordinate validation and handling
     */
    public function test_coordinate_handling(): void
    {
        config(['weather.openweather.api_key' => 'invalid-key-for-testing']);
        $client = new OpenWeatherClient();
        
        $testCases = [
            ['lat' => 0.0, 'lon' => 0.0],
            ['lat' => 40.7128, 'lon' => -74.0060],
            ['lat' => -33.8688, 'lon' => 151.2093],
            ['lat' => 90.0, 'lon' => 180.0],
            ['lat' => -90.0, 'lon' => -180.0],
        ];

        foreach ($testCases as $coords) {
            $result = $client->getCurrentByLatLon($coords['lat'], $coords['lon']);
            
            $this->assertInstanceOf(CurrentWeatherData::class, $result);
            $this->assertEquals($coords['lat'], $result->lat);
            $this->assertEquals($coords['lon'], $result->lon);
            
            // Should handle coordinates without throwing exceptions
            $this->addToAssertionCount(1);
        }
    }

    /**
     * Test that all CurrentWeatherData fields are properly initialized
     */
    public function test_current_weather_data_field_initialization(): void
    {
        config(['weather.openweather.api_key' => 'invalid-key-for-testing']);
        $client = new OpenWeatherClient();
        
        $result = $client->getCurrentByLatLon(40.7128, -74.0060);
        
        $this->assertInstanceOf(CurrentWeatherData::class, $result);
        
        // Test that all expected properties exist (may be null for invalid API)
        $this->assertObjectHasProperty('lat', $result);
        $this->assertObjectHasProperty('lon', $result);
        $this->assertObjectHasProperty('location', $result);
        $this->assertObjectHasProperty('country', $result);
        $this->assertObjectHasProperty('temp', $result);
        $this->assertObjectHasProperty('weather_id', $result);
        $this->assertObjectHasProperty('weather_main', $result);
        $this->assertObjectHasProperty('weather_description', $result);
        $this->assertObjectHasProperty('weather_icon', $result);
        $this->assertObjectHasProperty('feels_like', $result);
        $this->assertObjectHasProperty('pressure', $result);
        $this->assertObjectHasProperty('humidity', $result);
        $this->assertObjectHasProperty('visibility', $result);
        $this->assertObjectHasProperty('wind_speed', $result);
        $this->assertObjectHasProperty('wind_deg', $result);
        $this->assertObjectHasProperty('wind_gust', $result);
        $this->assertObjectHasProperty('cloudiness', $result);
        $this->assertObjectHasProperty('sunrise', $result);
        $this->assertObjectHasProperty('sunset', $result);
        $this->assertObjectHasProperty('time', $result);
        $this->assertObjectHasProperty('timezone', $result);
        $this->assertObjectHasProperty('error', $result);
        
        // With invalid API key, these should be correct
        $this->assertEquals(40.7128, $result->lat);
        $this->assertEquals(-74.0060, $result->lon);
        $this->assertNotNull($result->error);
    }

    /**
     * Test error handling with empty API key
     */
    public function test_error_handling_with_empty_api_key(): void
    {
        config(['weather.openweather.api_key' => '']);
        
        $client = new OpenWeatherClient();
        
        // The OpenWeatherMap library throws an InvalidArgumentException during client creation
        // which happens before the try-catch in getCurrentRaw, so it propagates up
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('You must provide an API key');
        
        $client->getCurrentByLatLon(40.7128, -74.0060);
    }

    /**
     * Test error handling with null API key
     */
    public function test_error_handling_with_null_api_key(): void
    {
        config(['weather.openweather.api_key' => null]);
        
        // The OpenWeatherClient constructor will fail with TypeError due to strict typing
        // when API key is null
        $this->expectException(\TypeError::class);
        
        $client = new OpenWeatherClient();
    }

    /**
     * Test different units configuration
     */
    public function test_different_units_configuration(): void
    {
        config(['weather.openweather.api_key' => 'invalid-key-for-testing']);
        
        // Test metric units
        config(['weather.units' => 'metric']);
        $client1 = new OpenWeatherClient();
        $result1 = $client1->getCurrentByLatLon(40.7128, -74.0060);
        $this->assertInstanceOf(CurrentWeatherData::class, $result1);
        
        // Test imperial units
        config(['weather.units' => 'imperial']);
        $client2 = new OpenWeatherClient();
        $result2 = $client2->getCurrentByLatLon(40.7128, -74.0060);
        $this->assertInstanceOf(CurrentWeatherData::class, $result2);
        
        // Test standard units
        config(['weather.units' => 'standard']);
        $client3 = new OpenWeatherClient();
        $result3 = $client3->getCurrentByLatLon(40.7128, -74.0060);
        $this->assertInstanceOf(CurrentWeatherData::class, $result3);
    }

    /**
     * Test floating point precision in coordinates
     */
    public function test_floating_point_precision_coordinates(): void
    {
        config(['weather.openweather.api_key' => 'invalid-key-for-testing']);
        $client = new OpenWeatherClient();
        
        $testCases = [
            ['lat' => 40.712801234567, 'lon' => -74.006009876543],
            ['lat' => 0.000001, 'lon' => 0.000001],
            ['lat' => 89.999999, 'lon' => 179.999999],
            ['lat' => -89.999999, 'lon' => -179.999999],
        ];

        foreach ($testCases as $coords) {
            $result = $client->getCurrentByLatLon($coords['lat'], $coords['lon']);
            
            $this->assertInstanceOf(CurrentWeatherData::class, $result);
            $this->assertEquals($coords['lat'], $result->lat);
            $this->assertEquals($coords['lon'], $result->lon);
        }
    }

    /**
     * Test method signature compatibility with WeatherClient interface
     */
    public function test_weather_client_interface_compatibility(): void
    {
        $client = new OpenWeatherClient();
        
        // Test that the client implements the WeatherClient interface
        $this->assertInstanceOf(\App\Services\WeatherClient::class, $client);
        
        // Test that required methods exist
        $this->assertTrue(method_exists($client, 'getCurrentByLatLon'));
        
        // Test method returns correct type
        $reflection = new \ReflectionMethod($client, 'getCurrentByLatLon');
        $returnType = $reflection->getReturnType();
        $this->assertNotNull($returnType);
        $this->assertEquals('App\Data\CurrentWeatherData', $returnType->getName());
    }

    /**
     * Test getCurrentRaw method signature and return types
     */
    public function test_get_current_raw_method_signature(): void
    {
        $client = new OpenWeatherClient();
        
        // Test that method exists
        $this->assertTrue(method_exists($client, 'getCurrentRaw'));
        
        // Test method parameter and return types
        $reflection = new \ReflectionMethod($client, 'getCurrentRaw');
        $parameters = $reflection->getParameters();
        
        $this->assertCount(2, $parameters);
        $this->assertEquals('lat', $parameters[0]->getName());
        $this->assertEquals('lon', $parameters[1]->getName());
        $this->assertEquals('float', $parameters[0]->getType()->getName());
        $this->assertEquals('float', $parameters[1]->getType()->getName());
        
        $returnType = $reflection->getReturnType();
        $this->assertNotNull($returnType);
    }

    /**
     * Test exception handling doesn't crash the application
     */
    public function test_exception_handling_stability(): void
    {
        // Use valid API key configurations that won't crash during instantiation
        $testConfigs = [
            ['api_key' => 'invalid-test-key', 'units' => 'metric'],
            ['api_key' => 'another-invalid-key', 'units' => 'imperial'],
            ['api_key' => 'test-key-123', 'units' => 'standard'],
        ];

        foreach ($testConfigs as $configSet) {
            config(['weather.openweather.api_key' => $configSet['api_key']]);
            config(['weather.units' => $configSet['units']]);
            
            $client = new OpenWeatherClient();
            
            // Should not throw exceptions, should return CurrentWeatherData with error
            $result = $client->getCurrentByLatLon(40.7128, -74.0060);
            
            $this->assertInstanceOf(CurrentWeatherData::class, $result);
            $this->assertEquals(40.7128, $result->lat);
            $this->assertEquals(-74.0060, $result->lon);
            // Should have error due to invalid API key
            $this->assertNotNull($result->error);
        }
    }

    /**
     * Test that configuration values are properly read
     */
    public function test_configuration_values_are_read(): void
    {
        // Test that changing config affects the client
        $testApiKey = 'test-unique-api-key-' . uniqid();
        $testUnits = 'imperial';
        
        config(['weather.openweather.api_key' => $testApiKey]);
        config(['weather.units' => $testUnits]);
        
        $client = new OpenWeatherClient();
        
        // We can't directly access private properties, but we can verify the client
        // was created without exceptions and handles the configuration
        $this->assertInstanceOf(OpenWeatherClient::class, $client);
        
        // Attempt to use the client - should not throw configuration-related exceptions
        $result = $client->getCurrentByLatLon(0.0, 0.0);
        $this->assertInstanceOf(CurrentWeatherData::class, $result);
    }

    /**
     * Test data transformation from API response to CurrentWeatherData
     */
    public function test_data_transformation_structure(): void
    {
        config(['weather.openweather.api_key' => 'invalid-key-for-testing']);
        $client = new OpenWeatherClient();
        
        // Test with various coordinates
        $coordinates = [
            [40.7128, -74.0060], // New York
            [51.5074, -0.1278],  // London
            [35.6762, 139.6503], // Tokyo
        ];

        foreach ($coordinates as [$lat, $lon]) {
            $result = $client->getCurrentByLatLon($lat, $lon);
            
            // Verify structure
            $this->assertInstanceOf(CurrentWeatherData::class, $result);
            $this->assertIsFloat($result->lat);
            $this->assertIsFloat($result->lon);
            
            // Error field should be string (due to invalid API key) or null
            $this->assertTrue(is_string($result->error) || is_null($result->error));
            
            // Other fields can be null due to API error, but should exist
            $this->assertTrue(property_exists($result, 'location'));
            $this->assertTrue(property_exists($result, 'temp'));
            $this->assertTrue(property_exists($result, 'weather_main'));
        }
    }
}