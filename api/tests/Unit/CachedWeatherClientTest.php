<?php

namespace Tests\Unit;

use App\Data\CurrentWeatherData;
use App\Helpers\WeatherCacheHelper;
use App\Jobs\RefreshWeatherCacheJob;
use App\Services\CachedWeatherClient;
use App\Services\WeatherClient;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use Mockery;

class CachedWeatherClientTest extends TestCase
{
    protected WeatherClient $mockWeatherClient;
    protected CacheRepository $mockCache;
    protected CachedWeatherClient $cachedClient;
    protected CurrentWeatherData $sampleWeatherData;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Fake the queue for all tests that need job dispatching
        Queue::fake();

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
        
        // Create cached client with 10 minutes (600 seconds) TTL
        $this->cachedClient = new CachedWeatherClient(
            $this->mockWeatherClient,
            $this->mockCache,
            600 // 10 minutes
        );
    }

    /**
     * Test that fresh cached data is returned immediately
     */
    public function test_returns_fresh_cached_data_when_available(): void
    {
        $lat = 40.7128;
        $lon = -74.0060;
        $cacheKey = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $timestampKey = $cacheKey . '_timestamp';
        
        // Mock fresh cached data (5 minutes old - within 10 minute threshold)
        $this->mockCache->shouldReceive('get')
            ->with($cacheKey)
            ->andReturn($this->sampleWeatherData);
            
        $this->mockCache->shouldReceive('get')
            ->with($timestampKey)
            ->andReturn(now()->subMinutes(5)); // 5 minutes old - fresh
            
        // Should not make API call or trigger background refresh
        $this->mockWeatherClient->shouldNotReceive('getCurrentByLatLon');
        
        $result = $this->cachedClient->getCurrentByLatLon($lat, $lon);
        
        $this->assertEquals($this->sampleWeatherData, $result);
        $this->assertEquals('New York', $result->location);
    }

    /**
     * Test that stale data is returned immediately while triggering background refresh
     */
    public function test_returns_stale_data_and_triggers_background_refresh(): void
    {
        $lat = 40.7128;
        $lon = -74.0060;
        $cacheKey = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $timestampKey = $cacheKey . '_timestamp';
        $lockKey = $cacheKey . '_refreshing';
        
        // Mock stale cached data (15 minutes old - beyond 10 minute threshold)
        $this->mockCache->shouldReceive('get')
            ->with($cacheKey)
            ->andReturn($this->sampleWeatherData);
            
        $staleTimestamp = now()->subSeconds(900); // 15 minutes = 900 seconds ago
        $this->mockCache->shouldReceive('get')
            ->with($timestampKey)
            ->andReturn($staleTimestamp); // 15 minutes old - stale
            
        // Mock cache lock check - no refresh in progress
        $this->mockCache->shouldReceive('has')
            ->with($lockKey)
            ->andReturn(false);
            
        // Mock setting the refresh lock
        $this->mockCache->shouldReceive('put')
            ->with($lockKey, true, 300)
            ->andReturn(true);
        
        // Should not make immediate API call
        $this->mockWeatherClient->shouldNotReceive('getCurrentByLatLon');
        
        $result = $this->cachedClient->getCurrentByLatLon($lat, $lon);
        
        // Should return stale data immediately
        $this->assertEquals($this->sampleWeatherData, $result);
        $this->assertEquals('New York', $result->location);
        
        // Should dispatch background refresh job
        Queue::assertPushed(RefreshWeatherCacheJob::class);
    }

    /**
     * Test that fresh data is fetched when cache is empty
     */
    public function test_fetches_fresh_data_when_cache_empty(): void
    {
        $lat = 40.7128;
        $lon = -74.0060;
        $cacheKey = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $timestampKey = $cacheKey . '_timestamp';
        
        // Mock empty cache
        $this->mockCache->shouldReceive('get')
            ->with($cacheKey)
            ->andReturn(null);
            
        // Timestamp won't be checked if cache data is null, but mock it anyway for safety
        $this->mockCache->shouldReceive('get')
            ->with($timestampKey)
            ->andReturn(null);
            
        // Mock API call
        $this->mockWeatherClient->shouldReceive('getCurrentByLatLon')
            ->with($lat, $lon)
            ->andReturn($this->sampleWeatherData);
            
        // Mock caching the fresh data
        $this->mockCache->shouldReceive('put')
            ->with($cacheKey, $this->sampleWeatherData, 3600)
            ->andReturn(true);
            
        $this->mockCache->shouldReceive('put')
            ->with($timestampKey, Mockery::type('Illuminate\Support\Carbon'), 3600)
            ->andReturn(true);
        
        $result = $this->cachedClient->getCurrentByLatLon($lat, $lon);
        
        $this->assertEquals($this->sampleWeatherData, $result);
        $this->assertEquals('New York', $result->location);
    }

    /**
     * Test that corrupted cache data is handled gracefully
     */
    public function test_handles_corrupted_cache_data_gracefully(): void
    {
        $lat = 40.7128;
        $lon = -74.0060;
        $cacheKey = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $timestampKey = $cacheKey . '_timestamp';
        
        // Mock corrupted cache data (string instead of CurrentWeatherData object)
        $this->mockCache->shouldReceive('get')
            ->with($cacheKey)
            ->andReturn('corrupted_data');
            
        // Timestamp won't be checked if cache data is not CurrentWeatherData
        $this->mockCache->shouldReceive('get')
            ->with($timestampKey)
            ->andReturn(null);
            
        // Should fetch fresh data when cache is corrupted
        $this->mockWeatherClient->shouldReceive('getCurrentByLatLon')
            ->with($lat, $lon)
            ->andReturn($this->sampleWeatherData);
            
        // Mock caching the fresh data
        $this->mockCache->shouldReceive('put')
            ->with($cacheKey, $this->sampleWeatherData, 3600)
            ->andReturn(true);
            
        $this->mockCache->shouldReceive('put')
            ->with($timestampKey, Mockery::type('Illuminate\Support\Carbon'), 3600)
            ->andReturn(true);
        
        $result = $this->cachedClient->getCurrentByLatLon($lat, $lon);
        
        $this->assertEquals($this->sampleWeatherData, $result);
        $this->assertEquals('New York', $result->location);
    }

    /**
     * Test that cache locking prevents duplicate background refreshes
     */
    public function test_cache_locking_prevents_race_conditions(): void
    {
        $lat = 40.7128;
        $lon = -74.0060;
        $cacheKey = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $timestampKey = $cacheKey . '_timestamp';
        $lockKey = $cacheKey . '_refreshing';
        
        // Mock stale cached data
        $this->mockCache->shouldReceive('get')
            ->with($cacheKey)
            ->andReturn($this->sampleWeatherData);
            
        $this->mockCache->shouldReceive('get')
            ->with($timestampKey)
            ->andReturn(now()->subMinutes(15)); // Stale data
            
        // Mock cache lock check - refresh already in progress
        $this->mockCache->shouldReceive('has')
            ->with($lockKey)
            ->andReturn(true);
        
        // Should NOT set a new lock or dispatch a new job
        $this->mockCache->shouldNotReceive('put');
        
        $result = $this->cachedClient->getCurrentByLatLon($lat, $lon);
        
        // Should still return stale data
        $this->assertEquals($this->sampleWeatherData, $result);
        
        // Should NOT dispatch a new background refresh job
        Queue::assertNotPushed(RefreshWeatherCacheJob::class);
    }

    /**
     * Test cache key generation consistency
     */
    public function test_cache_key_generation_consistency(): void
    {
        $lat = 40.7128;
        $lon = -74.0060;
        
        // Mock empty cache for multiple calls
        $this->mockCache->shouldReceive('get')
            ->andReturn(null);
            
        // Mock API calls
        $this->mockWeatherClient->shouldReceive('getCurrentByLatLon')
            ->andReturn($this->sampleWeatherData);
            
        // Mock caching - ensure same cache key is used
        $expectedCacheKey = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        
        $this->mockCache->shouldReceive('put')
            ->with($expectedCacheKey, Mockery::any(), Mockery::any())
            ->twice()
            ->andReturn(true);
            
        $this->mockCache->shouldReceive('put')
            ->with($expectedCacheKey . '_timestamp', Mockery::any(), Mockery::any())
            ->twice()
            ->andReturn(true);
        
        // Make two calls with same coordinates
        $this->cachedClient->getCurrentByLatLon($lat, $lon);
        $this->cachedClient->getCurrentByLatLon($lat, $lon);
        
        // Verify the cache key format
        $this->assertEquals('weather:current:40.7128:-74.006', $expectedCacheKey);
    }

    /**
     * Test that cache TTL configuration is respected
     */
    public function test_cache_ttl_configuration_is_respected(): void
    {
        // Create client with custom TTL (5 minutes = 300 seconds)
        $customCachedClient = new CachedWeatherClient(
            $this->mockWeatherClient,
            $this->mockCache,
            300 // 5 minutes
        );
        
        $lat = 40.7128;
        $lon = -74.0060;
        $cacheKey = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $timestampKey = $cacheKey . '_timestamp';
        
        // Mock data that's 7 minutes old (stale for 5-minute TTL)
        $this->mockCache->shouldReceive('get')
            ->with($cacheKey)
            ->andReturn($this->sampleWeatherData);
            
        $this->mockCache->shouldReceive('get')
            ->with($timestampKey)
            ->andReturn(now()->subMinutes(7));
            
        // Mock cache lock check
        $this->mockCache->shouldReceive('has')
            ->andReturn(false);
            
        $this->mockCache->shouldReceive('put')
            ->andReturn(true);
        
        $result = $customCachedClient->getCurrentByLatLon($lat, $lon);
        
        // Should return stale data and trigger refresh (because 7 min > 5 min TTL)
        $this->assertEquals($this->sampleWeatherData, $result);
        Queue::assertPushed(RefreshWeatherCacheJob::class);
    }

    /**
     * Test error handling when underlying weather client fails
     */
    public function test_handles_underlying_weather_client_errors(): void
    {
        $lat = 40.7128;
        $lon = -74.0060;
        $cacheKey = WeatherCacheHelper::buildCurrentWeatherKey($lat, $lon);
        $timestampKey = $cacheKey . '_timestamp';
        
        // Mock empty cache
        $this->mockCache->shouldReceive('get')
            ->with($cacheKey)
            ->andReturn(null);
            
        $this->mockCache->shouldReceive('get')
            ->with($timestampKey)
            ->andReturn(null);
            
        // Mock API failure
        $this->mockWeatherClient->shouldReceive('getCurrentByLatLon')
            ->with($lat, $lon)
            ->andThrow(new \Exception('API failed'));
        
        // Should propagate the exception
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('API failed');
        
        $this->cachedClient->getCurrentByLatLon($lat, $lon);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}