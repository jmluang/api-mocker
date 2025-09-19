<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Unit\Models;

use ApiMocker\Models\Scenario;
use ApiMocker\Models\ScenarioStep;
use ApiMocker\Models\SceneVariable;
use ApiMocker\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ScenarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_scenario_can_be_created(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'A test scenario for unit testing',
            'tags' => ['test', 'unit'],
            'is_active' => true,
        ]);

        $this->assertInstanceOf(Scenario::class, $scenario);
        $this->assertEquals('Test Scenario', $scenario->name);
        $this->assertEquals('A test scenario for unit testing', $scenario->description);
        $this->assertEquals(['test', 'unit'], $scenario->tags);
        $this->assertTrue($scenario->is_active);
    }

    public function test_scenario_has_correct_table_name(): void
    {
        $scenario = new Scenario();
        $this->assertEquals('apimocker_scenarios', $scenario->getTable());
    }

    public function test_scenario_has_correct_fillable_attributes(): void
    {
        $scenario = new Scenario();
        $expected = ['name', 'description', 'tags', 'is_active'];
        
        $this->assertEquals($expected, $scenario->getFillable());
    }

    public function test_scenario_casts_attributes_correctly(): void
    {
        $scenario = new Scenario();
        $expected = [
            'tags' => 'array',
            'is_active' => 'bool',
        ];
        
        $this->assertEquals($expected, $scenario->getCasts());
    }

    public function test_scenario_has_steps_relationship(): void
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

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $scenario->steps());
        $this->assertCount(1, $scenario->steps);
        $this->assertEquals($step->id, $scenario->steps->first()->id);
    }

    public function test_scenario_has_variables_relationship(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $variable = SceneVariable::create([
            'scenario_id' => $scenario->id,
            'step_key' => 'step_1',
            'variable_key' => 'user_id',
            'expression' => '$.data.id',
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $scenario->variables());
        $this->assertCount(1, $scenario->variables);
        $this->assertEquals($variable->id, $scenario->variables->first()->id);
    }

    public function test_scenario_steps_are_ordered_by_sort_order(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 2,
            'name' => 'Second Step',
            'http_method' => 'POST',
            'http_uri' => '/second',
        ]);

        ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 1,
            'name' => 'First Step',
            'http_method' => 'GET',
            'http_uri' => '/first',
        ]);

        $steps = $scenario->steps;
        $this->assertEquals('First Step', $steps[0]->name);
        $this->assertEquals('Second Step', $steps[1]->name);
    }

    public function test_scenario_defaults_is_active_to_true(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
        ]);

        $this->assertTrue($scenario->is_active);
    }

    public function test_scenario_can_be_inactive(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => false,
        ]);

        $this->assertFalse($scenario->is_active);
    }

    public function test_scenario_tags_can_be_null(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $this->assertNull($scenario->tags);
    }
}