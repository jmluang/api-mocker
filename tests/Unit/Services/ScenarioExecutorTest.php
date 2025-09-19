<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Unit\Services;

use ApiMocker\Models\RunHistory;
use ApiMocker\Models\Scenario;
use ApiMocker\Models\ScenarioStep;
use ApiMocker\Services\Scenarios\ScenarioExecutor;
use ApiMocker\Services\Scenarios\ScenarioRepository;
use ApiMocker\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

class ScenarioExecutorTest extends TestCase
{
    use RefreshDatabase;

    protected ScenarioExecutor $executor;
    protected ScenarioRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(ScenarioRepository::class);
        $this->executor = new ScenarioExecutor($this->repository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_execute_creates_run_history(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'A test scenario',
            'is_active' => true,
        ]);

        ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 1,
            'name' => 'First Step',
            'http_method' => 'GET',
            'http_uri' => '/api/test',
        ]);

        $result = $this->executor->execute((string) $scenario->id);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('run_id', $result);
        $this->assertArrayHasKey('run_uuid', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('started_at', $result);
        $this->assertArrayHasKey('logs', $result);
        $this->assertArrayHasKey('scenario', $result);

        $this->assertEquals('pending', $result['status']);
        $this->assertEquals([], $result['logs']);

        $this->assertDatabaseHas('apimocker_run_histories', [
            'scenario_id' => $scenario->id,
            'run_uuid' => $result['run_uuid'],
            'status' => 'pending',
        ]);
    }

    public function test_execute_returns_scenario_information(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'A test scenario',
            'is_active' => true,
        ]);

        ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 1,
            'name' => 'First Step',
            'http_method' => 'GET',
            'http_uri' => '/api/test',
        ]);

        ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 2,
            'name' => 'Second Step',
            'http_method' => 'POST',
            'http_uri' => '/api/create',
        ]);

        $result = $this->executor->execute((string) $scenario->id);

        $this->assertEquals((string) $scenario->id, $result['scenario']['id']);
        $this->assertEquals('Test Scenario', $result['scenario']['name']);
        $this->assertEquals(2, $result['scenario']['step_count']);
    }

    public function test_execute_with_options_sets_trigger_in_meta(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'A test scenario',
            'is_active' => true,
        ]);

        $options = ['trigger' => 'webhook'];

        $result = $this->executor->execute((string) $scenario->id, $options);

        $runHistory = RunHistory::where('run_uuid', $result['run_uuid'])->first();

        $this->assertNotNull($runHistory);
        $this->assertEquals(['trigger' => 'webhook'], $runHistory->meta);
    }

    public function test_execute_defaults_trigger_to_manual(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'A test scenario',
            'is_active' => true,
        ]);

        $result = $this->executor->execute((string) $scenario->id);

        $runHistory = RunHistory::where('run_uuid', $result['run_uuid'])->first();

        $this->assertNotNull($runHistory);
        $this->assertEquals(['trigger' => 'manual'], $runHistory->meta);
    }

    public function test_execute_generates_unique_uuid(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'A test scenario',
            'is_active' => true,
        ]);

        $result1 = $this->executor->execute((string) $scenario->id);
        $result2 = $this->executor->execute((string) $scenario->id);

        $this->assertNotEquals($result1['run_uuid'], $result2['run_uuid']);
    }

    public function test_execute_sets_started_at_timestamp(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'A test scenario',
            'is_active' => true,
        ]);

        $result = $this->executor->execute((string) $scenario->id);

        $this->assertNotNull($result['started_at']);
        $this->assertIsString($result['started_at']);

        $runHistory = RunHistory::where('run_uuid', $result['run_uuid'])->first();
        $this->assertNotNull($runHistory->started_at);
    }

    public function test_execute_throws_exception_for_non_existent_scenario(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->executor->execute('999');
    }

    public function test_execute_returns_correct_structure(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'A test scenario',
            'is_active' => true,
        ]);

        $result = $this->executor->execute((string) $scenario->id);

        $expectedKeys = ['run_id', 'run_uuid', 'status', 'started_at', 'logs', 'scenario'];
        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $result);
        }

        $expectedScenarioKeys = ['id', 'name', 'step_count'];
        foreach ($expectedScenarioKeys as $key) {
            $this->assertArrayHasKey($key, $result['scenario']);
        }
    }

    public function test_execute_loads_scenario_with_steps(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'A test scenario',
            'is_active' => true,
        ]);

        $step1 = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 1,
            'name' => 'First Step',
            'http_method' => 'GET',
            'http_uri' => '/api/test',
        ]);

        $step2 = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 2,
            'name' => 'Second Step',
            'http_method' => 'POST',
            'http_uri' => '/api/create',
        ]);

        $result = $this->executor->execute((string) $scenario->id);

        $this->assertEquals(2, $result['scenario']['step_count']);
    }
}