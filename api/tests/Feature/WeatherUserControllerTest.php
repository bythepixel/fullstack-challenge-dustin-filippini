<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\WeatherClient;
use App\Data\CurrentWeatherData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Mockery;

class WeatherUserControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Set test API key
        config(['app.weather_api_key' => 'test-api-key-12345']);
    }

    /**
     * Helper method to create users with coordinates
     */
    private function createUsersWithCoordinates(int $count = 5): void
    {
        for ($i = 0; $i < $count; $i++) {
            User::factory()->create([
                'latitude' => $this->faker->latitude,
                'longitude' => $this->faker->longitude,
            ]);
        }
    }

    /**
     * Helper method to mock weather client
     */
    private function mockWeatherClient(): void
    {
        $mockWeatherData = CurrentWeatherData::from([
            'lat' => 40.7128,
            'lon' => -74.0060,
            'location' => 'New York',
            'country' => 'US',
            'temp' => 72.5,
            'weather_id' => 800,
            'weather_main' => 'Clear',
            'weather_description' => 'clear sky',
            'weather_icon' => '01d',
            'feels_like' => 75.2,
            'pressure' => 1013,
            'humidity' => 60,
            'visibility' => 10000,
            'wind_speed' => 5.1,
            'wind_deg' => 230,
            'cloudiness' => 0,
            'sunrise' => 1638360000,
            'sunset' => 1638396000,
            'time' => now()->timestamp,
            'timezone' => -18000,
        ]);

        $weatherClientMock = Mockery::mock(WeatherClient::class);
        $weatherClientMock->shouldReceive('getCurrentByLatLon')
            ->andReturn($mockWeatherData);

        $this->app->instance(WeatherClient::class, $weatherClientMock);
    }

    /**
     * Test that users weather index requires API key
     */
    public function test_users_weather_index_requires_api_key(): void
    {
        // Create some test users
        $this->createUsersWithCoordinates(3);

        // Make request without API key
        $response = $this->getJson('/api/users/weather');

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'API key required',
                'message' => 'Please provide an API key via X-API-Key header or api_key query parameter'
            ]);
    }

    /**
     * Test that invalid API key is rejected
     */
    public function test_users_weather_index_rejects_invalid_api_key(): void
    {
        $this->createUsersWithCoordinates(3);

        // Make request with invalid API key
        $response = $this->withHeaders([
            'X-API-Key' => 'invalid-api-key'
        ])->getJson('/api/users/weather');

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Invalid API key',
                'message' => 'The provided API key is not valid'
            ]);
    }

    /**
     * Test that users weather index returns paginated data with valid API key
     */
    public function test_users_weather_index_returns_paginated_data(): void
    {
        $this->mockWeatherClient();
        $this->createUsersWithCoordinates(25); // Create more than default page size

        $response = $this->withHeaders([
            'X-API-Key' => 'test-api-key-12345'
        ])->getJson('/api/users/weather');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'latitude',
                        'longitude',
                        'weather' => [
                            'lat',
                            'lon',
                            'location',
                            'country',
                            'temp',
                            'weather_main',
                            'weather_description',
                        ]
                    ]
                ],
                'path',
                'per_page',
                'next_cursor',
                'prev_cursor',
                'total',
                'fetched_at'
            ]);

        // Verify pagination data
        $data = $response->json();
        $this->assertEquals(25, $data['total']);
        $this->assertCount(20, $data['data']); // Default per_page is 20
        $this->assertNotNull($data['next_cursor']); // Should have next page
        $this->assertNull($data['prev_cursor']); // First page has no previous
        $this->assertNotNull($data['fetched_at']);
    }

    /**
     * Test that weather data is properly included in user responses
     */
    public function test_users_weather_index_includes_weather_data(): void
    {
        $this->mockWeatherClient();
        $this->createUsersWithCoordinates(3);

        $response = $this->withHeaders([
            'X-API-Key' => 'test-api-key-12345'
        ])->getJson('/api/users/weather');

        $response->assertStatus(200);
        
        $data = $response->json();
        $firstUser = $data['data'][0];

        // Verify user has coordinates
        $this->assertNotNull($firstUser['latitude']);
        $this->assertNotNull($firstUser['longitude']);

        // Verify weather data structure
        $this->assertArrayHasKey('weather', $firstUser);
        $weather = $firstUser['weather'];
        
        $this->assertArrayHasKey('location', $weather);
        $this->assertArrayHasKey('country', $weather);
        $this->assertArrayHasKey('temp', $weather);
        $this->assertArrayHasKey('weather_main', $weather);
        $this->assertArrayHasKey('weather_description', $weather);
        $this->assertEquals('New York', $weather['location']);
        $this->assertEquals('Clear', $weather['weather_main']);
    }

    /**
     * Test that per_page parameter respects limits
     */
    public function test_users_weather_index_respects_per_page_limit(): void
    {
        $this->mockWeatherClient();
        $this->createUsersWithCoordinates(15);

        // Test with per_page = 5
        $response = $this->withHeaders([
            'X-API-Key' => 'test-api-key-12345'
        ])->getJson('/api/users/weather?per_page=5');

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertCount(5, $data['data']);
        $this->assertEquals(15, $data['total']);

        // Test with per_page = 10
        $response = $this->withHeaders([
            'X-API-Key' => 'test-api-key-12345'
        ])->getJson('/api/users/weather?per_page=10');

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertCount(10, $data['data']);

        // Test maximum limit (50) - Laravel validates per_page and returns 422 for values > 50
        $this->createUsersWithCoordinates(40); // Total 55 users now
        $response = $this->withHeaders([
            'X-API-Key' => 'test-api-key-12345'
        ])->getJson('/api/users/weather?per_page=100'); // Request more than max

        // Laravel validates per_page parameter and returns 422 for invalid values
        $response->assertStatus(422)
            ->assertJson([
                'message' => 'The per page must not be greater than 50.',
                'errors' => [
                    'per_page' => [
                        'The per page must not be greater than 50.'
                    ]
                ]
            ]);

        // Test with valid max limit (50)
        $response = $this->withHeaders([
            'X-API-Key' => 'test-api-key-12345'
        ])->getJson('/api/users/weather?per_page=50');

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertLessThanOrEqual(50, count($data['data']));
    }

    /**
     * Test single user weather endpoint
     */
    public function test_users_weather_show_returns_single_user(): void
    {
        $this->mockWeatherClient();
        $user = User::factory()->create([
            'name' => 'Test User',
            'latitude' => 40.7128,
            'longitude' => -74.0060,
        ]);

        $response = $this->withHeaders([
            'X-API-Key' => 'test-api-key-12345'
        ])->getJson("/api/user/{$user->id}/weather");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => [
                    'id',
                    'name',
                    'latitude',
                    'longitude',
                    'weather' => [
                        'lat',
                        'lon',
                        'location',
                        'country',
                        'temp',
                        'weather_main',
                    ]
                ],
                'fetched_at'
            ]);

        $data = $response->json();
        $this->assertEquals($user->id, $data['user']['id']);
        $this->assertEquals('Test User', $data['user']['name']);
        $this->assertEquals('New York', $data['user']['weather']['location']);
        $this->assertNotNull($data['fetched_at']);
    }

    /**
     * Test single user endpoint with non-existent user
     */
    public function test_users_weather_show_returns_404_for_nonexistent_user(): void
    {
        $response = $this->withHeaders([
            'X-API-Key' => 'test-api-key-12345'
        ])->getJson('/api/user/999/weather');

        $response->assertStatus(404)
            ->assertJson([
                'error' => 'User not found'
            ]);
    }

    /**
     * Test single user endpoint with user that has invalid coordinates (0,0)
     */
    public function test_users_weather_show_handles_user_with_invalid_coordinates(): void
    {
        // Create user with invalid coordinates (0,0) which are technically valid but represent no real location
        $user = User::factory()->create([
            'name' => 'User With Invalid Coordinates',
            'latitude' => 0.0,
            'longitude' => 0.0,
        ]);

        $response = $this->withHeaders([
            'X-API-Key' => 'test-api-key-12345'
        ])->getJson("/api/user/{$user->id}/weather");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => [
                    'id',
                    'name',
                    'latitude',
                    'longitude',
                    'weather' => [
                        'lat',
                        'lon',
                        'location',
                        'country',
                        'temp',
                    ]
                ],
                'fetched_at'
            ]);

        $data = $response->json();
        $this->assertEquals($user->id, $data['user']['id']);
        $this->assertEquals('User With Invalid Coordinates', $data['user']['name']);
        $this->assertEquals(0.0, $data['user']['latitude']);
        $this->assertEquals(0.0, $data['user']['longitude']);
        $this->assertArrayHasKey('weather', $data['user']); // Weather should still be appended
        $this->assertNotNull($data['fetched_at']);
    }

    /**
     * Test that API properly filters users and handles coordinate validation
     */
    public function test_users_weather_index_handles_coordinate_filtering(): void
    {
        $this->mockWeatherClient();
        
        // Create users with valid coordinates
        $this->createUsersWithCoordinates(3);
        
        // Since the database schema doesn't allow NULL coordinates,
        // we test that the API correctly handles the current data structure
        $response = $this->withHeaders([
            'X-API-Key' => 'test-api-key-12345'
        ])->getJson('/api/users/weather');

        $response->assertStatus(200);
        $data = $response->json();
        
        // Should return all users since they all have coordinates
        $this->assertCount(3, $data['data']);
        $this->assertEquals(3, $data['total']);
        
        // Verify all returned users have non-null coordinates
        foreach ($data['data'] as $user) {
            $this->assertNotNull($user['latitude']);
            $this->assertNotNull($user['longitude']);
            $this->assertIsFloat($user['latitude']);
            $this->assertIsFloat($user['longitude']);
        }
    }

    /**
     * Test API key via query parameter
     */
    public function test_api_key_works_via_query_parameter(): void
    {
        $this->mockWeatherClient();
        $this->createUsersWithCoordinates(2);

        $response = $this->getJson('/api/users/weather?api_key=test-api-key-12345');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'total',
                'fetched_at'
            ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}