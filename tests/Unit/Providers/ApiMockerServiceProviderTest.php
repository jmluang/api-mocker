<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Unit\Providers;

use ApiMocker\Providers\ApiMockerServiceProvider;
use ApiMocker\Support\ApiMocker;
use ApiMocker\Tests\TestCase;
use Illuminate\Support\Facades\Route;

class ApiMockerServiceProviderTest extends TestCase
{
    public function test_service_provider_registers_api_mocker_singleton(): void
    {
        $apiMocker1 = $this->app->make(ApiMocker::class);
        $apiMocker2 = $this->app->make(ApiMocker::class);

        $this->assertInstanceOf(ApiMocker::class, $apiMocker1);
        $this->assertSame($apiMocker1, $apiMocker2);
    }

    public function test_service_provider_merges_config(): void
    {
        $this->assertNotNull(config('apimocker'));
    }

    public function test_service_provider_registers_routes(): void
    {
        $routeExists = false;
        
        foreach (Route::getRoutes() as $route) {
            if (str_contains($route->getName() ?? '', 'apimocker.')) {
                $routeExists = true;
                break;
            }
        }

        $this->assertTrue($routeExists, 'API Mocker routes should be registered');
    }

    public function test_routes_have_correct_middleware(): void
    {
        $scenarioIndexRoute = Route::getRoutes()->getByName('apimocker.scenarios.index');
        
        $this->assertNotNull($scenarioIndexRoute);
        
        $middleware = $scenarioIndexRoute->gatherMiddleware();
        
        // Check that default middleware is applied (web, auth)
        $this->assertContains('web', $middleware);
        $this->assertContains('auth', $middleware);
    }

    public function test_routes_have_correct_prefix(): void
    {
        $scenarioIndexRoute = Route::getRoutes()->getByName('apimocker.scenarios.index');
        
        $this->assertNotNull($scenarioIndexRoute);
        
        $uri = $scenarioIndexRoute->uri();
        
        // Check that the route has the correct prefix
        $this->assertStringStartsWith('api-mocker', $uri);
    }

    public function test_dashboard_route_exists(): void
    {
        $dashboardRoute = Route::getRoutes()->getByName('apimocker.dashboard');
        
        $this->assertNotNull($dashboardRoute);
        $this->assertEquals('api-mocker', $dashboardRoute->uri());
    }

    public function test_scenario_routes_exist(): void
    {
        $routes = [
            'apimocker.scenarios.index',
            'apimocker.scenarios.store',
            'apimocker.scenarios.show',
            'apimocker.scenarios.update',
            'apimocker.scenarios.run',
        ];

        foreach ($routes as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} should exist");
        }
    }

    public function test_run_routes_exist(): void
    {
        $routes = [
            'apimocker.runs.index',
            'apimocker.runs.show',
        ];

        foreach ($routes as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} should exist");
        }
    }

    public function test_route_discovery_route_exists(): void
    {
        $route = Route::getRoutes()->getByName('apimocker.routes.discover');
        
        $this->assertNotNull($route);
        $this->assertEquals('api-mocker/routes/discover', $route->uri());
    }

    public function test_scenario_routes_have_correct_methods(): void
    {
        $routeMethodExpectations = [
            'apimocker.scenarios.index' => ['GET', 'HEAD'],
            'apimocker.scenarios.store' => ['POST'],
            'apimocker.scenarios.show' => ['GET', 'HEAD'],
            'apimocker.scenarios.update' => ['PUT', 'PATCH'],
            'apimocker.scenarios.run' => ['POST'],
        ];

        foreach ($routeMethodExpectations as $routeName => $expectedMethods) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} should exist");
            
            $actualMethods = $route->methods();
            foreach ($expectedMethods as $method) {
                $this->assertContains($method, $actualMethods, "Route {$routeName} should accept {$method} method");
            }
        }
    }

    public function test_run_routes_have_correct_methods(): void
    {
        $routeMethodExpectations = [
            'apimocker.runs.index' => ['GET', 'HEAD'],
            'apimocker.runs.show' => ['GET', 'HEAD'],
        ];

        foreach ($routeMethodExpectations as $routeName => $expectedMethods) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} should exist");
            
            $actualMethods = $route->methods();
            foreach ($expectedMethods as $method) {
                $this->assertContains($method, $actualMethods, "Route {$routeName} should accept {$method} method");
            }
        }
    }

    public function test_route_discovery_route_has_correct_method(): void
    {
        $route = Route::getRoutes()->getByName('apimocker.routes.discover');
        
        $this->assertNotNull($route);
        
        $methods = $route->methods();
        $this->assertContains('GET', $methods);
        $this->assertContains('HEAD', $methods);
    }

    public function test_scenario_routes_have_correct_uris(): void
    {
        $routeUriExpectations = [
            'apimocker.scenarios.index' => 'api-mocker/scenarios',
            'apimocker.scenarios.store' => 'api-mocker/scenarios',
            'apimocker.scenarios.show' => 'api-mocker/scenarios/{scenario}',
            'apimocker.scenarios.update' => 'api-mocker/scenarios/{scenario}',
            'apimocker.scenarios.run' => 'api-mocker/scenarios/{scenario}/run',
        ];

        foreach ($routeUriExpectations as $routeName => $expectedUri) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} should exist");
            $this->assertEquals($expectedUri, $route->uri(), "Route {$routeName} should have URI {$expectedUri}");
        }
    }

    public function test_run_routes_have_correct_uris(): void
    {
        $routeUriExpectations = [
            'apimocker.runs.index' => 'api-mocker/runs',
            'apimocker.runs.show' => 'api-mocker/runs/{run}',
        ];

        foreach ($routeUriExpectations as $routeName => $expectedUri) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} should exist");
            $this->assertEquals($expectedUri, $route->uri(), "Route {$routeName} should have URI {$expectedUri}");
        }
    }

    public function test_routes_point_to_correct_controllers(): void
    {
        $routeControllerExpectations = [
            'apimocker.scenarios.index' => 'ApiMocker\\Http\\Controllers\\ScenarioController@index',
            'apimocker.scenarios.store' => 'ApiMocker\\Http\\Controllers\\ScenarioController@store',
            'apimocker.scenarios.show' => 'ApiMocker\\Http\\Controllers\\ScenarioController@show',
            'apimocker.scenarios.update' => 'ApiMocker\\Http\\Controllers\\ScenarioController@update',
            'apimocker.scenarios.run' => 'ApiMocker\\Http\\Controllers\\ScenarioController@run',
            'apimocker.runs.index' => 'ApiMocker\\Http\\Controllers\\RunController@index',
            'apimocker.runs.show' => 'ApiMocker\\Http\\Controllers\\RunController@show',
            'apimocker.routes.discover' => 'ApiMocker\\Http\\Controllers\\RouteDiscoveryController@index',
        ];

        foreach ($routeControllerExpectations as $routeName => $expectedAction) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} should exist");
            $this->assertEquals($expectedAction, $route->getActionName(), "Route {$routeName} should point to {$expectedAction}");
        }
    }

    public function test_api_mocker_version_constant_exists(): void
    {
        $apiMocker = $this->app->make(ApiMocker::class);
        
        $this->assertTrue(defined(ApiMocker::class . '::VERSION'));
        $this->assertIsString(ApiMocker::VERSION);
        $this->assertNotEmpty(ApiMocker::VERSION);
    }
}