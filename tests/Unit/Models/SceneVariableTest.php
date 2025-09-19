<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Unit\Models;

use ApiMocker\Models\Scenario;
use ApiMocker\Models\SceneVariable;
use ApiMocker\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SceneVariableTest extends TestCase
{
    use RefreshDatabase;

    public function test_scene_variable_can_be_created(): void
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

        $this->assertInstanceOf(SceneVariable::class, $variable);
        $this->assertEquals($scenario->id, $variable->scenario_id);
        $this->assertEquals('step_1', $variable->step_key);
        $this->assertEquals('user_id', $variable->variable_key);
        $this->assertEquals('$.data.id', $variable->expression);
    }

    public function test_scene_variable_has_correct_table_name(): void
    {
        $variable = new SceneVariable();
        $this->assertEquals('apimocker_scene_variables', $variable->getTable());
    }

    public function test_scene_variable_has_correct_fillable_attributes(): void
    {
        $variable = new SceneVariable();
        $expected = [
            'scenario_id',
            'step_key',
            'variable_key',
            'expression',
        ];
        
        $this->assertEquals($expected, $variable->getFillable());
    }

    public function test_scene_variable_belongs_to_scenario(): void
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

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $variable->scenario());
        $this->assertEquals($scenario->id, $variable->scenario->id);
        $this->assertEquals($scenario->name, $variable->scenario->name);
    }

    public function test_scene_variable_supports_jsonpath_expressions(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $expressions = [
            '$.data.id',
            '$.response.user.name',
            '$.items[0].id',
            '$.users[?(@.active==true)].id',
            '$.meta.pagination.total',
        ];

        foreach ($expressions as $expression) {
            $variable = SceneVariable::create([
                'scenario_id' => $scenario->id,
                'step_key' => 'step_1',
                'variable_key' => 'extracted_value',
                'expression' => $expression,
            ]);

            $this->assertEquals($expression, $variable->expression);
        }
    }

    public function test_scene_variable_supports_different_step_keys(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $stepKeys = ['step_1', 'login', 'create_user', 'get_profile', 'step_final'];

        foreach ($stepKeys as $stepKey) {
            $variable = SceneVariable::create([
                'scenario_id' => $scenario->id,
                'step_key' => $stepKey,
                'variable_key' => 'extracted_value',
                'expression' => '$.data.id',
            ]);

            $this->assertEquals($stepKey, $variable->step_key);
        }
    }

    public function test_scene_variable_supports_different_variable_keys(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $variableKeys = ['user_id', 'token', 'session_id', 'order_number', 'transaction_id'];

        foreach ($variableKeys as $variableKey) {
            $variable = SceneVariable::create([
                'scenario_id' => $scenario->id,
                'step_key' => 'step_1',
                'variable_key' => $variableKey,
                'expression' => '$.data.value',
            ]);

            $this->assertEquals($variableKey, $variable->variable_key);
        }
    }

    public function test_multiple_variables_can_belong_to_same_scenario(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $variable1 = SceneVariable::create([
            'scenario_id' => $scenario->id,
            'step_key' => 'step_1',
            'variable_key' => 'user_id',
            'expression' => '$.data.user.id',
        ]);

        $variable2 = SceneVariable::create([
            'scenario_id' => $scenario->id,
            'step_key' => 'step_1',
            'variable_key' => 'token',
            'expression' => '$.data.token',
        ]);

        $variable3 = SceneVariable::create([
            'scenario_id' => $scenario->id,
            'step_key' => 'step_2',
            'variable_key' => 'order_id',
            'expression' => '$.data.order.id',
        ]);

        $this->assertEquals($scenario->id, $variable1->scenario_id);
        $this->assertEquals($scenario->id, $variable2->scenario_id);
        $this->assertEquals($scenario->id, $variable3->scenario_id);

        $this->assertCount(3, $scenario->variables);
    }

    public function test_scene_variable_can_extract_from_different_steps(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $variable = SceneVariable::create([
            'scenario_id' => $scenario->id,
            'step_key' => 'authentication_step',
            'variable_key' => 'auth_token',
            'expression' => '$.data.access_token',
        ]);

        $this->assertEquals('authentication_step', $variable->step_key);
        $this->assertEquals('auth_token', $variable->variable_key);
        $this->assertEquals('$.data.access_token', $variable->expression);
    }
}