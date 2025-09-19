<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Feature;

use ApiMocker\Services\Routes\RouteScanner;
use ApiMocker\Tests\TestCase;
use Mockery;

class RouteDiscoveryControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Skip auth middleware for testing
        $this->withoutMiddleware();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_index_returns_discovered_routes(): void
    {
        $mockRouteScanner = Mockery::mock(RouteScanner::class);
        $mockRouteScanner->shouldReceive('discover')
            ->once()
            ->andReturn([
                [
                    'name' => 'users.index',
                    'uri' => 'api/users',
                    'methods' => ['GET'],
                    'action' => 'App\\Http\\Controllers\\UserController@index',
                    'middleware' => ['api', 'auth'],
                    'parameters' => [
                        ['name' => 'page', 'type' => 'int', 'required' => false]
                    ]
                ],
                [
                    'name' => 'users.store',
                    'uri' => 'api/users',
                    'methods' => ['POST'],
                    'action' => 'App\\Http\\Controllers\\UserController@store',
                    'middleware' => ['api', 'auth'],
                    'parameters' => [
                        ['name' => 'name', 'type' => 'string', 'required' => true],
                        ['name' => 'email', 'type' => 'string', 'required' => true]
                    ]
                ]
            ]);

        $this->app->instance(RouteScanner::class, $mockRouteScanner);

        $response = $this->get(route('apimocker.routes.discover'));

        $response->assertOk();
        $response->assertJson([
            'data' => [
                [
                    'name' => 'users.index',
                    'uri' => 'api/users',
                    'methods' => ['GET'],
                    'action' => 'App\\Http\\Controllers\\UserController@index',
                    'middleware' => ['api', 'auth'],
                    'parameters' => [
                        ['name' => 'page', 'type' => 'int', 'required' => false]
                    ]
                ],
                [
                    'name' => 'users.store',
                    'uri' => 'api/users',
                    'methods' => ['POST'],
                    'action' => 'App\\Http\\Controllers\\UserController@store',
                    'middleware' => ['api', 'auth'],
                    'parameters' => [
                        ['name' => 'name', 'type' => 'string', 'required' => true],
                        ['name' => 'email', 'type' => 'string', 'required' => true]
                    ]
                ]
            ]
        ]);
    }

    public function test_index_returns_empty_data_when_no_routes(): void
    {
        $mockRouteScanner = Mockery::mock(RouteScanner::class);
        $mockRouteScanner->shouldReceive('discover')
            ->once()
            ->andReturn([]);

        $this->app->instance(RouteScanner::class, $mockRouteScanner);

        $response = $this->get(route('apimocker.routes.discover'));

        $response->assertOk();
        $response->assertJson([
            'data' => []
        ]);
    }

    public function test_index_returns_json_response(): void
    {
        $mockRouteScanner = Mockery::mock(RouteScanner::class);
        $mockRouteScanner->shouldReceive('discover')
            ->once()
            ->andReturn([
                [
                    'name' => 'test.route',
                    'uri' => 'test',
                    'methods' => ['GET'],
                    'action' => 'TestController@test',
                    'middleware' => [],
                    'parameters' => []
                ]
            ]);

        $this->app->instance(RouteScanner::class, $mockRouteScanner);

        $response = $this->get(route('apimocker.routes.discover'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json');
    }

    public function test_index_includes_route_parameters(): void
    {
        $mockRouteScanner = Mockery::mock(RouteScanner::class);
        $mockRouteScanner->shouldReceive('discover')
            ->once()
            ->andReturn([
                [
                    'name' => 'users.show',
                    'uri' => 'api/users/{id}',
                    'methods' => ['GET'],
                    'action' => 'App\\Http\\Controllers\\UserController@show',
                    'middleware' => ['api'],
                    'parameters' => [
                        [
                            'name' => 'id',
                            'type' => 'int',
                            'description' => 'User ID',
                            'required' => true,
                            'source' => 'signature',
                            'default' => null
                        ],
                        [
                            'name' => 'include',
                            'type' => 'string',
                            'description' => 'Related data to include',
                            'required' => false,
                            'source' => 'phpdoc',
                            'default' => null
                        ]
                    ]
                ]
            ]);

        $this->app->instance(RouteScanner::class, $mockRouteScanner);

        $response = $this->get(route('apimocker.routes.discover'));

        $response->assertOk();
        $response->assertJsonPath('data.0.parameters.0.name', 'id');
        $response->assertJsonPath('data.0.parameters.0.type', 'int');
        $response->assertJsonPath('data.0.parameters.0.required', true);
        $response->assertJsonPath('data.0.parameters.1.name', 'include');
        $response->assertJsonPath('data.0.parameters.1.required', false);
    }

    public function test_index_includes_middleware_information(): void
    {
        $mockRouteScanner = Mockery::mock(RouteScanner::class);
        $mockRouteScanner->shouldReceive('discover')
            ->once()
            ->andReturn([
                [
                    'name' => 'admin.users.index',
                    'uri' => 'admin/users',
                    'methods' => ['GET'],
                    'action' => 'App\\Http\\Controllers\\Admin\\UserController@index',
                    'middleware' => ['web', 'auth', 'admin', 'throttle:60,1'],
                    'parameters' => []
                ]
            ]);

        $this->app->instance(RouteScanner::class, $mockRouteScanner);

        $response = $this->get(route('apimocker.routes.discover'));

        $response->assertOk();
        $response->assertJsonPath('data.0.middleware', ['web', 'auth', 'admin', 'throttle:60,1']);
    }

    public function test_index_handles_routes_with_multiple_methods(): void
    {
        $mockRouteScanner = Mockery::mock(RouteScanner::class);
        $mockRouteScanner->shouldReceive('discover')
            ->once()
            ->andReturn([
                [
                    'name' => 'users.create_or_update',
                    'uri' => 'api/users/{id?}',
                    'methods' => ['POST', 'PUT'],
                    'action' => 'App\\Http\\Controllers\\UserController@createOrUpdate',
                    'middleware' => ['api'],
                    'parameters' => [
                        ['name' => 'id', 'type' => 'int', 'required' => false]
                    ]
                ]
            ]);

        $this->app->instance(RouteScanner::class, $mockRouteScanner);

        $response = $this->get(route('apimocker.routes.discover'));

        $response->assertOk();
        $response->assertJsonPath('data.0.methods', ['POST', 'PUT']);
    }

    public function test_route_discovery_endpoint_exists(): void
    {
        $this->assertTrue(route('apimocker.routes.discover') !== null);
    }

    public function test_index_calls_route_scanner_discover_method(): void
    {
        $mockRouteScanner = Mockery::mock(RouteScanner::class);
        $mockRouteScanner->shouldReceive('discover')
            ->once()
            ->andReturn([]);

        $this->app->instance(RouteScanner::class, $mockRouteScanner);

        $this->get(route('apimocker.routes.discover'));

        // The expectation is set in the mock, if discover() is not called, the test will fail
    }
}