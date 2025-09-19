<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Unit\Services;

use ApiMocker\Services\Parameters\ParameterExtractor;
use ApiMocker\Tests\TestCase;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Mockery;
use ReflectionMethod;

class ParameterExtractorTest extends TestCase
{
    protected ParameterExtractor $extractor;
    protected Container $container;

    protected function setUp(): void
    {
        parent::setUp();

        $this->container = Mockery::mock(Container::class);
        $this->extractor = new ParameterExtractor($this->container);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_for_route_returns_empty_for_closure_action(): void
    {
        $route = Mockery::mock(Route::class);
        $route->shouldReceive('getActionName')
            ->andReturn('Closure');

        $result = $this->extractor->forRoute($route);

        $this->assertEquals([], $result);
    }

    public function test_for_route_returns_empty_for_action_without_at_symbol(): void
    {
        $route = Mockery::mock(Route::class);
        $route->shouldReceive('getActionName')
            ->andReturn('SomeController');

        $result = $this->extractor->forRoute($route);

        $this->assertEquals([], $result);
    }

    public function test_for_route_returns_empty_for_non_existent_controller(): void
    {
        $route = Mockery::mock(Route::class);
        $route->shouldReceive('getActionName')
            ->andReturn('NonExistentController@method');

        $result = $this->extractor->forRoute($route);

        $this->assertEquals([], $result);
    }

    public function test_for_controller_extracts_from_signature(): void
    {
        $result = $this->extractor->forController(TestController::class, 'simpleMethod');

        $expected = [
            [
                'name' => 'name',
                'type' => 'string',
                'description' => '',
                'required' => true,
                'source' => 'signature',
                'default' => null,
            ],
            [
                'name' => 'age',
                'type' => 'int',
                'description' => '',
                'required' => false,
                'source' => 'signature',
                'default' => 18,
            ]
        ];

        $this->assertEquals($expected, $result);
    }

    public function test_for_controller_extracts_from_docblock(): void
    {
        $result = $this->extractor->forController(TestController::class, 'methodWithDocblock');

        $expected = [
            [
                'name' => 'userId',
                'type' => 'int',
                'description' => 'The user ID',
                'required' => true,
                'source' => 'phpdoc',
                'default' => null,
            ],
            [
                'name' => 'limit',
                'type' => 'int',
                'description' => 'Number of items to return',
                'required' => true,
                'source' => 'phpdoc',
                'default' => null,
            ]
        ];

        $this->assertEquals($expected, $result);
    }

    public function test_for_controller_skips_request_parameters(): void
    {
        $result = $this->extractor->forController(TestController::class, 'methodWithRequest');

        $expected = [
            [
                'name' => 'id',
                'type' => 'int',
                'description' => '',
                'required' => true,
                'source' => 'signature',
                'default' => null,
            ]
        ];

        $this->assertEquals($expected, $result);
    }

    public function test_for_controller_skips_custom_request_parameters(): void
    {
        $result = $this->extractor->forController(TestController::class, 'methodWithCustomRequest');

        $expected = [
            [
                'name' => 'id',
                'type' => 'int',
                'description' => '',
                'required' => true,
                'source' => 'signature',
                'default' => null,
            ]
        ];

        $this->assertEquals($expected, $result);
    }

    public function test_for_controller_prefers_docblock_over_signature(): void
    {
        $result = $this->extractor->forController(TestController::class, 'methodWithBoth');

        $this->assertEquals('phpdoc', $result[0]['source']);
        $this->assertEquals('The name parameter', $result[0]['description']);
    }

    public function test_for_controller_handles_nullable_types(): void
    {
        $result = $this->extractor->forController(TestController::class, 'methodWithNullable');

        $expected = [
            [
                'name' => 'name',
                'type' => 'string',
                'description' => '',
                'required' => false,
                'source' => 'signature',
                'default' => null,
            ]
        ];

        $this->assertEquals($expected, $result);
    }
}

class TestController
{
    public function simpleMethod(string $name, int $age = 18): void
    {
    }

    /**
     * @param int $userId The user ID
     * @param int $limit Number of items to return
     */
    public function methodWithDocblock(): void
    {
    }

    public function methodWithRequest(Request $request, int $id): void
    {
    }

    public function methodWithCustomRequest(TestRequest $request, int $id): void
    {
    }

    /**
     * @param string $name The name parameter
     */
    public function methodWithBoth(string $name): void
    {
    }

    public function methodWithNullable(?string $name = null): void
    {
    }
}

class TestRequest extends Request
{
}