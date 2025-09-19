<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Unit\Services;

use ApiMocker\Models\Scenario;
use ApiMocker\Models\ScenarioStep;
use ApiMocker\Services\Scenarios\ScenarioRepository;
use ApiMocker\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ScenarioRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected ScenarioRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->repository = new ScenarioRepository();
    }

    public function test_list_returns_empty_array_when_no_scenarios(): void
    {
        $result = $this->repository->list();

        $this->assertEquals([], $result);
    }

    public function test_list_returns_scenarios_ordered_by_updated_at_desc(): void
    {
        $scenario1 = Scenario::create([
            'name' => 'First Scenario',
            'description' => 'First',
            'is_active' => true,
        ]);
        $scenario1->updated_at = now()->subHour();
        $scenario1->save();

        $scenario2 = Scenario::create([
            'name' => 'Second Scenario',
            'description' => 'Second',
            'is_active' => true,
        ]);
        $scenario2->updated_at = now();
        $scenario2->save();

        $result = $this->repository->list();

        $this->assertCount(2, $result);
        $this->assertEquals('Second Scenario', $result[0]['name']);
        $this->assertEquals('First Scenario', $result[1]['name']);
    }

    public function test_list_returns_correct_structure(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test description',
            'is_active' => true,
        ]);

        $result = $this->repository->list();

        $this->assertCount(1, $result);
        
        $item = $result[0];
        $this->assertArrayHasKey('id', $item);
        $this->assertArrayHasKey('name', $item);
        $this->assertArrayHasKey('updated_at', $item);
        
        $this->assertEquals((string) $scenario->id, $item['id']);
        $this->assertEquals('Test Scenario', $item['name']);
        $this->assertIsString($item['updated_at']);
    }

    public function test_create_creates_scenario_with_name_and_description(): void
    {
        $payload = [
            'name' => 'New Scenario',
            'description' => 'A new test scenario',
        ];

        $scenarioId = $this->repository->create($payload);

        $this->assertIsString($scenarioId);
        
        $this->assertDatabaseHas('apimocker_scenarios', [
            'id' => $scenarioId,
            'name' => 'New Scenario',
            'description' => 'A new test scenario',
        ]);
    }

    public function test_create_creates_scenario_with_null_description(): void
    {
        $payload = [
            'name' => 'New Scenario',
        ];

        $scenarioId = $this->repository->create($payload);

        $this->assertDatabaseHas('apimocker_scenarios', [
            'id' => $scenarioId,
            'name' => 'New Scenario',
            'description' => null,
        ]);
    }

    public function test_create_returns_string_id(): void
    {
        $payload = [
            'name' => 'Test Scenario',
            'description' => 'Test',
        ];

        $scenarioId = $this->repository->create($payload);

        $this->assertIsString($scenarioId);
        $this->assertNotEmpty($scenarioId);
    }

    public function test_find_returns_scenario_with_steps(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test description',
            'tags' => ['test', 'api'],
            'is_active' => true,
        ]);

        $step1 = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 1,
            'name' => 'First Step',
            'http_method' => 'GET',
            'http_uri' => '/api/users',
            'assertions' => ['status' => 200],
        ]);

        $step2 = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 2,
            'name' => 'Second Step',
            'http_method' => 'POST',
            'http_uri' => '/api/users',
            'assertions' => ['status' => 201],
        ]);

        $result = $this->repository->find((string) $scenario->id);

        $expectedKeys = ['id', 'name', 'description', 'tags', 'is_active', 'steps'];
        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $result);
        }

        $this->assertEquals((string) $scenario->id, $result['id']);
        $this->assertEquals('Test Scenario', $result['name']);
        $this->assertEquals('Test description', $result['description']);
        $this->assertEquals(['test', 'api'], $result['tags']);
        $this->assertTrue($result['is_active']);

        $this->assertCount(2, $result['steps']);
        
        $this->assertEquals((string) $step1->id, $result['steps'][0]['id']);
        $this->assertEquals('First Step', $result['steps'][0]['name']);
        $this->assertEquals('GET', $result['steps'][0]['method']);
        $this->assertEquals('/api/users', $result['steps'][0]['uri']);
        $this->assertEquals(1, $result['steps'][0]['sort_order']);
        $this->assertEquals(['status' => 200], $result['steps'][0]['assertions']);

        $this->assertEquals((string) $step2->id, $result['steps'][1]['id']);
        $this->assertEquals('Second Step', $result['steps'][1]['name']);
        $this->assertEquals('POST', $result['steps'][1]['method']);
        $this->assertEquals('/api/users', $result['steps'][1]['uri']);
        $this->assertEquals(2, $result['steps'][1]['sort_order']);
        $this->assertEquals(['status' => 201], $result['steps'][1]['assertions']);
    }

    public function test_find_returns_scenario_without_steps(): void
    {
        $scenario = Scenario::create([
            'name' => 'Empty Scenario',
            'description' => 'No steps',
            'is_active' => true,
        ]);

        $result = $this->repository->find((string) $scenario->id);

        $this->assertEquals((string) $scenario->id, $result['id']);
        $this->assertEquals('Empty Scenario', $result['name']);
        $this->assertEquals('No steps', $result['description']);
        $this->assertCount(0, $result['steps']);
    }

    public function test_find_throws_exception_for_non_existent_scenario(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->repository->find('999');
    }

    public function test_find_returns_correct_step_structure(): void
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
            'http_uri' => '/api/test',
            'assertions' => ['status' => 200, 'json_path' => '$.data.id'],
        ]);

        $result = $this->repository->find((string) $scenario->id);

        $expectedStepKeys = ['id', 'name', 'method', 'uri', 'sort_order', 'assertions'];
        foreach ($expectedStepKeys as $key) {
            $this->assertArrayHasKey($key, $result['steps'][0]);
        }

        $stepData = $result['steps'][0];
        $this->assertEquals((string) $step->id, $stepData['id']);
        $this->assertEquals('Test Step', $stepData['name']);
        $this->assertEquals('GET', $stepData['method']);
        $this->assertEquals('/api/test', $stepData['uri']);
        $this->assertEquals(1, $stepData['sort_order']);
        $this->assertEquals(['status' => 200, 'json_path' => '$.data.id'], $stepData['assertions']);
    }

    public function test_find_handles_scenario_with_null_fields(): void
    {
        $scenario = Scenario::create([
            'name' => 'Minimal Scenario',
            'is_active' => true,
        ]);

        $result = $this->repository->find((string) $scenario->id);

        $this->assertEquals('Minimal Scenario', $result['name']);
        $this->assertNull($result['description']);
        $this->assertNull($result['tags']);
        $this->assertTrue($result['is_active']);
        $this->assertCount(0, $result['steps']);
    }
}