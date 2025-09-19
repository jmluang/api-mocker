<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Unit\Services;

use ApiMocker\Services\Parameters\ParameterExtractor;
use ApiMocker\Services\Routes\RouteScanner;
use ApiMocker\Tests\TestCase;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Mockery;

class RoutesScannerTest extends TestCase
{
    protected RouteScanner $scanner;
    protected Router $router;
    protected ParameterExtractor $parameterExtractor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->router = Mockery::mock(Router::class);
        $this->parameterExtractor = Mockery::mock(ParameterExtractor::class);
        $this->scanner = new RouteScanner($this->router, $this->parameterExtractor);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_discover_returns_empty_array_when_no_routes(): void
    {
        $this->router->shouldReceive('getRoutes')
            ->once()
            ->andReturn([]);

        $result = $this->scanner->discover();

        $this->assertEquals([], $result);
    }

    public function test_discover_filters_out_closure_routes(): void
    {
        $closureRoute = Mockery::mock(Route::class);
        $closureRoute->shouldReceive('getActionName')
            ->andReturn('Closure');

        $this->router->shouldReceive('getRoutes')
            ->once()
            ->andReturn([$closureRoute]);

        $result = $this->scanner->discover();

        $this->assertEquals([], $result);
    }

    public function test_discover_filters_out_ignition_routes(): void
    {
        $ignitionRoute = Mockery::mock(Route::class);
        $ignitionRoute->shouldReceive('getActionName')
            ->andReturn('Spatie\\LaravelIgnition\\Http\\Controllers\\ExecuteSolutionController@index');
        $ignitionRoute->shouldReceive('uri')
            ->andReturn('_ignition/execute-solution');

        $this->router->shouldReceive('getRoutes')
            ->once()
            ->andReturn([$ignitionRoute]);

        $result = $this->scanner->discover();

        $this->assertEquals([], $result);
    }

    public function test_discover_transforms_valid_routes(): void
    {
        $route = Mockery::mock(Route::class);
        $route->shouldReceive('getActionName')
            ->andReturn('App\\Http\\Controllers\\UserController@index');
        $route->shouldReceive('uri')
            ->andReturn('api/users');
        $route->shouldReceive('getName')
            ->andReturn('users.index');
        $route->shouldReceive('methods')
            ->andReturn(['GET', 'HEAD']);
        $route->shouldReceive('gatherMiddleware')
            ->andReturn(['auth', 'api']);

        $this->parameterExtractor->shouldReceive('forRoute')
            ->with($route)
            ->andReturn([
                ['name' => 'page', 'type' => 'int', 'required' => false]
            ]);

        $this->router->shouldReceive('getRoutes')
            ->once()
            ->andReturn([$route]);

        $result = $this->scanner->discover();

        $expected = [[
            'name' => 'users.index',
            'uri' => 'api/users',
            'methods' => ['GET'],
            'action' => 'App\\Http\\Controllers\\UserController@index',
            'middleware' => ['auth', 'api'],
            'parameters' => [
                ['name' => 'page', 'type' => 'int', 'required' => false]
            ]
        ]];

        $this->assertEquals($expected, $result);
    }

    public function test_normalize_methods_removes_head_method(): void
    {
        $route = Mockery::mock(Route::class);
        $route->shouldReceive('getActionName')
            ->andReturn('App\\Http\\Controllers\\UserController@show');
        $route->shouldReceive('uri')
            ->andReturn('api/users/{id}');
        $route->shouldReceive('getName')
            ->andReturn('users.show');
        $route->shouldReceive('methods')
            ->andReturn(['GET', 'HEAD']);
        $route->shouldReceive('gatherMiddleware')
            ->andReturn([]);

        $this->parameterExtractor->shouldReceive('forRoute')
            ->with($route)
            ->andReturn([]);

        $this->router->shouldReceive('getRoutes')
            ->once()
            ->andReturn([$route]);

        $result = $this->scanner->discover();

        $this->assertEquals(['GET'], $result[0]['methods']);
    }

    public function test_normalize_middleware_removes_duplicates(): void
    {
        $route = Mockery::mock(Route::class);
        $route->shouldReceive('getActionName')
            ->andReturn('App\\Http\\Controllers\\UserController@store');
        $route->shouldReceive('uri')
            ->andReturn('api/users');
        $route->shouldReceive('getName')
            ->andReturn('users.store');
        $route->shouldReceive('methods')
            ->andReturn(['POST']);
        $route->shouldReceive('gatherMiddleware')
            ->andReturn(['auth', 'api', 'auth', 'throttle']);

        $this->parameterExtractor->shouldReceive('forRoute')
            ->with($route)
            ->andReturn([]);

        $this->router->shouldReceive('getRoutes')
            ->once()
            ->andReturn([$route]);

        $result = $this->scanner->discover();

        $this->assertEquals(['auth', 'api', 'throttle'], $result[0]['middleware']);
    }

    public function test_discover_handles_multiple_valid_routes(): void
    {
        $route1 = Mockery::mock(Route::class);
        $route1->shouldReceive('getActionName')
            ->andReturn('App\\Http\\Controllers\\UserController@index');
        $route1->shouldReceive('uri')
            ->andReturn('api/users');
        $route1->shouldReceive('getName')
            ->andReturn('users.index');
        $route1->shouldReceive('methods')
            ->andReturn(['GET', 'HEAD']);
        $route1->shouldReceive('gatherMiddleware')
            ->andReturn(['api']);

        $route2 = Mockery::mock(Route::class);
        $route2->shouldReceive('getActionName')
            ->andReturn('App\\Http\\Controllers\\UserController@store');
        $route2->shouldReceive('uri')
            ->andReturn('api/users');
        $route2->shouldReceive('getName')
            ->andReturn('users.store');
        $route2->shouldReceive('methods')
            ->andReturn(['POST']);
        $route2->shouldReceive('gatherMiddleware')
            ->andReturn(['api', 'auth']);

        $this->parameterExtractor->shouldReceive('forRoute')
            ->twice()
            ->andReturn([]);

        $this->router->shouldReceive('getRoutes')
            ->once()
            ->andReturn([$route1, $route2]);

        $result = $this->scanner->discover();

        $this->assertCount(2, $result);
        $this->assertEquals('users.index', $result[0]['name']);
        $this->assertEquals('users.store', $result[1]['name']);
    }

    public function test_discover_handles_route_without_name(): void
    {
        $route = Mockery::mock(Route::class);
        $route->shouldReceive('getActionName')
            ->andReturn('App\\Http\\Controllers\\TestController@test');
        $route->shouldReceive('uri')
            ->andReturn('test');
        $route->shouldReceive('getName')
            ->andReturn(null);
        $route->shouldReceive('methods')
            ->andReturn(['GET']);
        $route->shouldReceive('gatherMiddleware')
            ->andReturn([]);

        $this->parameterExtractor->shouldReceive('forRoute')
            ->with($route)
            ->andReturn([]);

        $this->router->shouldReceive('getRoutes')
            ->once()
            ->andReturn([$route]);

        $result = $this->scanner->discover();

        $this->assertNull($result[0]['name']);
    }
}