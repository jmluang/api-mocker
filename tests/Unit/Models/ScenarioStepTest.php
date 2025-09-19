<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Unit\Models;

use ApiMocker\Models\Scenario;
use ApiMocker\Models\ScenarioStep;
use ApiMocker\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ScenarioStepTest extends TestCase
{
    use RefreshDatabase;

    public function test_scenario_step_can_be_created(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $step = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 1,
            'name' => 'Test Step',
            'http_method' => 'POST',
            'http_uri' => '/api/test',
            'request_headers' => ['Content-Type' => 'application/json'],
            'request_payload' => ['name' => 'test'],
            'assertions' => ['status' => 200],
            'extractions' => ['user_id' => '$.data.id'],
            'is_optional' => false,
        ]);

        $this->assertInstanceOf(ScenarioStep::class, $step);
        $this->assertEquals($scenario->id, $step->scenario_id);
        $this->assertEquals(1, $step->sort_order);
        $this->assertEquals('Test Step', $step->name);
        $this->assertEquals('POST', $step->http_method);
        $this->assertEquals('/api/test', $step->http_uri);
        $this->assertEquals(['Content-Type' => 'application/json'], $step->request_headers);
        $this->assertEquals(['name' => 'test'], $step->request_payload);
        $this->assertEquals(['status' => 200], $step->assertions);
        $this->assertEquals(['user_id' => '$.data.id'], $step->extractions);
        $this->assertFalse($step->is_optional);
    }

    public function test_scenario_step_has_correct_table_name(): void
    {
        $step = new ScenarioStep();
        $this->assertEquals('apimocker_scenario_steps', $step->getTable());
    }

    public function test_scenario_step_has_correct_fillable_attributes(): void
    {
        $step = new ScenarioStep();
        $expected = [
            'scenario_id',
            'sort_order',
            'name',
            'http_method',
            'http_uri',
            'request_headers',
            'request_payload',
            'assertions',
            'extractions',
            'is_optional',
        ];
        
        $this->assertEquals($expected, $step->getFillable());
    }

    public function test_scenario_step_casts_attributes_correctly(): void
    {
        $step = new ScenarioStep();
        $expected = [
            'request_headers' => 'array',
            'request_payload' => 'array',
            'assertions' => 'array',
            'extractions' => 'array',
            'is_optional' => 'bool',
        ];
        
        $this->assertEquals($expected, $step->getCasts());
    }

    public function test_scenario_step_belongs_to_scenario(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $step = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 1,
            'name' => 'Test Step',
            'http_method' => 'GET',
            'http_uri' => '/test',
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $step->scenario());
        $this->assertEquals($scenario->id, $step->scenario->id);
        $this->assertEquals($scenario->name, $step->scenario->name);
    }

    public function test_scenario_step_defaults_sort_order_to_zero(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $step = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'name' => 'Test Step',
            'http_method' => 'GET',
            'http_uri' => '/test',
        ]);

        $this->assertEquals(0, $step->sort_order);
    }

    public function test_scenario_step_defaults_is_optional_to_false(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $step = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'name' => 'Test Step',
            'http_method' => 'GET',
            'http_uri' => '/test',
        ]);

        $this->assertFalse($step->is_optional);
    }

    public function test_scenario_step_can_be_optional(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $step = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'name' => 'Test Step',
            'http_method' => 'GET',
            'http_uri' => '/test',
            'is_optional' => true,
        ]);

        $this->assertTrue($step->is_optional);
    }

    public function test_scenario_step_json_fields_can_be_null(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $step = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'name' => 'Test Step',
            'http_method' => 'GET',
            'http_uri' => '/test',
        ]);

        $this->assertNull($step->request_headers);
        $this->assertNull($step->request_payload);
        $this->assertNull($step->assertions);
        $this->assertNull($step->extractions);
    }
}