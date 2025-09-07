<?php

namespace Tests\Unit;

use App\Data\CurrentWeatherData;
use App\Jobs\RefreshWeatherCacheJob;
use App\Services\CachedWeatherClient;
use App\Services\WeatherClient;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
use Mockery;

class RefreshWeatherCacheJobTest extends TestCase
{
    protected WeatherClient $mockWeatherClient;
    protected CacheRepository $mockCache;
    protected CurrentWeatherData $sampleWeatherData;

    protected function setUp(): void
    {
        parent::setUp();

        // Create sample weather data
        $this->sampleWeatherData = CurrentWeatherData::from([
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

        // Create mocks
        $this->mockWeatherClient = Mockery::mock(WeatherClient::class);
        $this->mockCache = Mockery::mock(CacheRepository::class);
    }

    /**
     * Test successful cache refresh with concrete WeatherClient
     */
    public function test_successfully_refreshes_cache_with_concrete_client(): void
    {
        Log::shouldReceive('debug')
            ->with('Refreshing weather cache for coordinates: 40.7128, -74.006')
            ->once();

        Log::shouldReceive('debug')
            ->with('Successfully refreshed weather cache for coordinates: 40.7128, -74.006')
            ->once();

        // Mock app() calls to return our mocks
        $this->app->instance(WeatherClient::class, $this->mockWeatherClient);
        $this->app->instance(CacheRepository::class, $this->mockCache);

        // Mock successful API call
        $this->mockWeatherClient->shouldReceive('getCurrentByLatLon')
            ->with(40.7128, -74.006)
            ->once()
            ->andReturn($this->sampleWeatherData);

        // Mock cache updates
        $this->mockCache->shouldReceive('put')
            ->with('test_cache_key', $this->sampleWeatherData, 3600)
            ->once()
            ->andReturn(true);

        $this->mockCache->shouldReceive('put')
            ->with('test_timestamp_key', Mockery::type('Illuminate\Support\Carbon'), 3600)
            ->once()
            ->andReturn(true);

        // Mock lock release
        $this->mockCache->shouldReceive('forget')
            ->with('test_lock_key')
            ->once()
            ->andReturn(true);

        $job = new RefreshWeatherCacheJob(
            40.7128,
            -74.006,
            'test_cache_key',
            'test_timestamp_key',
            'test_lock_key'
        );

        // Execute the job and verify no exceptions are thrown
        $job->handle();
        
        // Verify all mock expectations were met
        $this->addToAssertionCount(1);
    }

    /**
     * Test successful cache refresh with CachedWeatherClient (using reflection)
     */
    public function test_successfully_refreshes_cache_with_cached_client_reflection(): void
    {
        Log::shouldReceive('debug')
            ->with('Refreshing weather cache for coordinates: 40.7128, -74.006')
            ->once();

        Log::shouldReceive('debug')
            ->with('Successfully refreshed weather cache for coordinates: 40.7128, -74.006')
            ->once();

        // Create a real CachedWeatherClient with our mock as the underlying client
        $cachedClient = new CachedWeatherClient(
            $this->mockWeatherClient,
            $this->mockCache,
            600
        );

        // Mock app() calls
        $this->app->instance(WeatherClient::class, $cachedClient);
        $this->app->instance(CacheRepository::class, $this->mockCache);

        // Mock successful API call on the underlying client
        $this->mockWeatherClient->shouldReceive('getCurrentByLatLon')
            ->with(40.7128, -74.006)
            ->once()
            ->andReturn($this->sampleWeatherData);

        // Mock cache updates
        $this->mockCache->shouldReceive('put')
            ->with('test_cache_key', $this->sampleWeatherData, 3600)
            ->once()
            ->andReturn(true);

        $this->mockCache->shouldReceive('put')
            ->with('test_timestamp_key', Mockery::type('Illuminate\Support\Carbon'), 3600)
            ->once()
            ->andReturn(true);

        // Mock lock release
        $this->mockCache->shouldReceive('forget')
            ->with('test_lock_key')
            ->once()
            ->andReturn(true);

        $job = new RefreshWeatherCacheJob(
            40.7128,
            -74.006,
            'test_cache_key',
            'test_timestamp_key',
            'test_lock_key'
        );

        $job->handle();
        
        // Verify reflection extraction worked correctly
        $this->addToAssertionCount(1);
    }

    /**
     * Test handling of API failures during cache refresh
     */
    public function test_handles_api_failure_gracefully(): void
    {
        Log::shouldReceive('debug')
            ->with('Refreshing weather cache for coordinates: 40.7128, -74.006')
            ->once();

        Log::shouldReceive('warning')
            ->with('Failed to refresh weather cache for coordinates 40.7128, -74.006: API connection failed')
            ->once();

        // Mock app() calls
        $this->app->instance(WeatherClient::class, $this->mockWeatherClient);
        $this->app->instance(CacheRepository::class, $this->mockCache);

        // Mock API failure
        $this->mockWeatherClient->shouldReceive('getCurrentByLatLon')
            ->with(40.7128, -74.006)
            ->once()
            ->andThrow(new \Exception('API connection failed'));

        // Should not attempt to update cache
        $this->mockCache->shouldNotReceive('put');

        // Should still release lock in finally block
        $this->mockCache->shouldReceive('forget')
            ->with('test_lock_key')
            ->once()
            ->andReturn(true);

        $job = new RefreshWeatherCacheJob(
            40.7128,
            -74.006,
            'test_cache_key',
            'test_timestamp_key',
            'test_lock_key'
        );

        // Should not throw exception - job handles it gracefully
        $job->handle();
        
        // Verify job completed without throwing exception
        $this->addToAssertionCount(1);
    }

    /**
     * Test that lock is always released even when cache operations fail
     */
    public function test_always_releases_lock_even_on_cache_failure(): void
    {
        Log::shouldReceive('debug')
            ->with('Refreshing weather cache for coordinates: 40.7128, -74.006')
            ->once();

        Log::shouldReceive('warning')
            ->with('Failed to refresh weather cache for coordinates 40.7128, -74.006: Cache operation failed')
            ->once();

        // Mock app() calls
        $this->app->instance(WeatherClient::class, $this->mockWeatherClient);
        $this->app->instance(CacheRepository::class, $this->mockCache);

        // Mock successful API call
        $this->mockWeatherClient->shouldReceive('getCurrentByLatLon')
            ->with(40.7128, -74.006)
            ->once()
            ->andReturn($this->sampleWeatherData);

        // Mock cache failure
        $this->mockCache->shouldReceive('put')
            ->with('test_cache_key', $this->sampleWeatherData, 3600)
            ->once()
            ->andThrow(new \Exception('Cache operation failed'));

        // Should still release lock in finally block
        $this->mockCache->shouldReceive('forget')
            ->with('test_lock_key')
            ->once()
            ->andReturn(true);

        $job = new RefreshWeatherCacheJob(
            40.7128,
            -74.006,
            'test_cache_key',
            'test_timestamp_key',
            'test_lock_key'
        );

        // Should not throw exception
        $job->handle();
        
        // Verify job completed without throwing exception
        $this->addToAssertionCount(1);
    }

    /**
     * Test job failure handling and lock cleanup
     */
    public function test_failed_job_releases_lock_and_logs_error(): void
    {
        Log::shouldReceive('error')
            ->with('RefreshWeatherCacheJob failed', [
                'latitude' => 40.7128,
                'longitude' => -74.006,
                'cache_key' => 'test_cache_key',
                'exception' => 'Test failure'
            ])
            ->once();

        // Mock cache for lock release in failed() method
        $this->app->instance(CacheRepository::class, $this->mockCache);

        $this->mockCache->shouldReceive('forget')
            ->with('test_lock_key')
            ->once()
            ->andReturn(true);

        $job = new RefreshWeatherCacheJob(
            40.7128,
            -74.006,
            'test_cache_key',
            'test_timestamp_key',
            'test_lock_key'
        );

        $exception = new \Exception('Test failure');
        $job->failed($exception);
        
        // Verify failed method completed without throwing exception
        $this->addToAssertionCount(1);
    }

    /**
     * Test job configuration properties
     */
    public function test_job_has_correct_configuration(): void
    {
        $job = new RefreshWeatherCacheJob(
            40.7128,
            -74.006,
            'test_cache_key',
            'test_timestamp_key',
            'test_lock_key'
        );

        $this->assertEquals(2, $job->tries);
        $this->assertEquals(60, $job->timeout);
    }

    /**
     * Test job with different coordinate values
     */
    public function test_handles_various_coordinate_values(): void
    {
        $testCases = [
            ['lat' => 0.0, 'lon' => 0.0],           // Equator/Prime Meridian
            ['lat' => -33.8688, 'lon' => 151.2093], // Sydney (negative lat)
            ['lat' => 51.5074, 'lon' => -0.1278],   // London (negative lon)
            ['lat' => -34.6037, 'lon' => -58.3816], // Buenos Aires (both negative)
        ];

        foreach ($testCases as $index => $coords) {
            Log::shouldReceive('debug')->twice();
            
            // Mock app() calls
            $this->app->instance(WeatherClient::class, $this->mockWeatherClient);
            $this->app->instance(CacheRepository::class, $this->mockCache);

            // Mock successful API call
            $this->mockWeatherClient->shouldReceive('getCurrentByLatLon')
                ->with($coords['lat'], $coords['lon'])
                ->once()
                ->andReturn($this->sampleWeatherData);

            // Mock cache operations
            $this->mockCache->shouldReceive('put')->twice()->andReturn(true);
            $this->mockCache->shouldReceive('forget')->once()->andReturn(true);

            $job = new RefreshWeatherCacheJob(
                $coords['lat'],
                $coords['lon'],
                "cache_key_{$index}",
                "timestamp_key_{$index}",
                "lock_key_{$index}"
            );

            $job->handle();
        }
        
        // Verify all test cases completed successfully
        $this->assertCount(4, $testCases);
    }

    /**
     * Test that job properly handles cache put returning false
     */
    public function test_handles_cache_put_returning_false(): void
    {
        Log::shouldReceive('debug')
            ->with('Refreshing weather cache for coordinates: 40.7128, -74.006')
            ->once();

        Log::shouldReceive('debug')
            ->with('Successfully refreshed weather cache for coordinates: 40.7128, -74.006')
            ->once();

        // Mock app() calls
        $this->app->instance(WeatherClient::class, $this->mockWeatherClient);
        $this->app->instance(CacheRepository::class, $this->mockCache);

        // Mock successful API call
        $this->mockWeatherClient->shouldReceive('getCurrentByLatLon')
            ->with(40.7128, -74.006)
            ->once()
            ->andReturn($this->sampleWeatherData);

        // Mock cache operations returning false (but not throwing exceptions)
        $this->mockCache->shouldReceive('put')
            ->with('test_cache_key', $this->sampleWeatherData, 3600)
            ->once()
            ->andReturn(false);

        $this->mockCache->shouldReceive('put')
            ->with('test_timestamp_key', Mockery::type('Illuminate\Support\Carbon'), 3600)
            ->once()
            ->andReturn(false);

        // Should still release lock
        $this->mockCache->shouldReceive('forget')
            ->with('test_lock_key')
            ->once()
            ->andReturn(true);

        $job = new RefreshWeatherCacheJob(
            40.7128,
            -74.006,
            'test_cache_key',
            'test_timestamp_key',
            'test_lock_key'
        );

        // Should complete without issues even if cache put returns false
        $job->handle();
        
        // Verify job handled cache put failure gracefully
        $this->addToAssertionCount(1);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}