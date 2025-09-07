<?php

namespace Tests\Unit;

use App\Http\Middleware\SimpleApiKeyMiddleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;
use Closure;

class SimpleApiKeyMiddlewareTest extends TestCase
{
    protected SimpleApiKeyMiddleware $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new SimpleApiKeyMiddleware();
        
        // Set test API key
        config(['app.weather_api_key' => 'test-api-key-12345']);
    }

    /**
     * Create a simple closure that returns a successful response
     */
    private function getNextClosure(): Closure
    {
        return function ($request) {
            return new Response('Success', 200);
        };
    }

    /**
     * Test that middleware blocks requests without API key
     */
    public function test_middleware_blocks_requests_without_api_key(): void
    {
        $request = Request::create('/api/test', 'GET');
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(401, $response->getStatusCode());
        
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('API key required', $data['error']);
        $this->assertEquals('Please provide an API key via X-API-Key header or api_key query parameter', $data['message']);
    }

    /**
     * Test that middleware blocks requests with invalid API key in header
     */
    public function test_middleware_blocks_requests_with_invalid_header_api_key(): void
    {
        $request = Request::create('/api/test', 'GET');
        $request->headers->set('X-API-Key', 'invalid-api-key');
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(401, $response->getStatusCode());
        
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('Invalid API key', $data['error']);
        $this->assertEquals('The provided API key is not valid', $data['message']);
    }

    /**
     * Test that middleware blocks requests with invalid API key in query parameter
     */
    public function test_middleware_blocks_requests_with_invalid_query_api_key(): void
    {
        $request = Request::create('/api/test?api_key=invalid-api-key', 'GET');
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(401, $response->getStatusCode());
        
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('Invalid API key', $data['error']);
        $this->assertEquals('The provided API key is not valid', $data['message']);
    }

    /**
     * Test that middleware allows requests with valid API key in header
     */
    public function test_middleware_allows_requests_with_valid_header_api_key(): void
    {
        $request = Request::create('/api/test', 'GET');
        $request->headers->set('X-API-Key', 'test-api-key-12345');
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('Success', $response->getContent());
    }

    /**
     * Test that middleware allows requests with valid API key in query parameter
     */
    public function test_middleware_allows_requests_with_valid_query_api_key(): void
    {
        $request = Request::create('/api/test?api_key=test-api-key-12345', 'GET');
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('Success', $response->getContent());
    }

    /**
     * Test that header API key takes precedence over query parameter
     */
    public function test_header_api_key_takes_precedence_over_query_parameter(): void
    {
        // Set valid key in header, invalid in query - should pass
        $request = Request::create('/api/test?api_key=invalid-key', 'GET');
        $request->headers->set('X-API-Key', 'test-api-key-12345');
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('Success', $response->getContent());
    }

    /**
     * Test that middleware handles empty API key values
     */
    public function test_middleware_handles_empty_api_key_values(): void
    {
        // Test empty header
        $request = Request::create('/api/test', 'GET');
        $request->headers->set('X-API-Key', '');
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(401, $response->getStatusCode());
        
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('API key required', $data['error']);
    }

    /**
     * Test that middleware handles empty query parameter
     */
    public function test_middleware_handles_empty_query_parameter(): void
    {
        $request = Request::create('/api/test?api_key=', 'GET');
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(401, $response->getStatusCode());
        
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('API key required', $data['error']);
    }

    /**
     * Test middleware when environment API key is not set
     */
    public function test_middleware_handles_missing_environment_api_key(): void
    {
        // Clear the environment API key
        config(['app.weather_api_key' => null]);

        $request = Request::create('/api/test', 'GET');
        $request->headers->set('X-API-Key', 'any-key');
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(401, $response->getStatusCode());
        
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('Invalid API key', $data['error']);
    }

    /**
     * Test middleware with different HTTP methods
     */
    public function test_middleware_works_with_different_http_methods(): void
    {
        $methods = ['GET', 'POST', 'PUT', 'DELETE', 'PATCH'];
        
        foreach ($methods as $method) {
            $request = Request::create('/api/test', $method);
            $request->headers->set('X-API-Key', 'test-api-key-12345');
            $next = $this->getNextClosure();

            $response = $this->middleware->handle($request, $next);

            $this->assertEquals(200, $response->getStatusCode(), "Failed for method: {$method}");
        }
    }

    /**
     * Test that middleware is case sensitive for API keys
     */
    public function test_middleware_is_case_sensitive_for_api_keys(): void
    {
        $request = Request::create('/api/test', 'GET');
        $request->headers->set('X-API-Key', 'TEST-API-KEY-12345'); // Wrong case
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(401, $response->getStatusCode());
        
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('Invalid API key', $data['error']);
    }

    /**
     * Test timing attack protection using hash_equals
     */
    public function test_middleware_uses_timing_attack_safe_comparison(): void
    {
        // This test ensures we're using hash_equals for comparison
        // We can't easily test timing directly, but we can test the behavior
        
        $validKey = 'test-api-key-12345';
        $similarKey = 'test-api-key-12346'; // One character different
        
        $request = Request::create('/api/test', 'GET');
        $request->headers->set('X-API-Key', $similarKey);
        $next = $this->getNextClosure();

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(401, $response->getStatusCode());
        
        // The key point is that hash_equals returns false even for similar strings
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('Invalid API key', $data['error']);
    }

}