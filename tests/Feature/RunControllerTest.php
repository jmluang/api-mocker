<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Feature;

use ApiMocker\Models\RunHistory;
use ApiMocker\Models\RunLog;
use ApiMocker\Models\Scenario;
use ApiMocker\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RunControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Skip auth middleware for testing
        $this->withoutMiddleware();
    }

    public function test_index_displays_runs_list(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test description',
            'is_active' => true,
        ]);

        $run1 = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid-1',
            'status' => 'completed',
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(30),
        ]);

        $run2 = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid-2',
            'status' => 'running',
            'started_at' => now()->subMinutes(10),
        ]);

        $response = $this->get(route('apimocker.runs.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Runs/Index')
                ->has('runs', 2)
                ->where('runs.0.run_uuid', 'test-uuid-2') // Most recent first
                ->where('runs.0.status', 'running')
                ->where('runs.1.run_uuid', 'test-uuid-1')
                ->where('runs.1.status', 'completed')
        );
    }

    public function test_index_displays_empty_list_when_no_runs(): void
    {
        $response = $this->get(route('apimocker.runs.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Runs/Index')
                ->has('runs', 0)
        );
    }

    public function test_index_limits_results_to_50(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'is_active' => true,
        ]);

        // Create 60 run histories
        for ($i = 0; $i < 60; $i++) {
            RunHistory::create([
                'scenario_id' => $scenario->id,
                'run_uuid' => "test-uuid-{$i}",
                'status' => 'completed',
            ]);
        }

        $response = $this->get(route('apimocker.runs.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Runs/Index')
                ->has('runs', 50) // Should be limited to 50
        );
    }

    public function test_show_displays_run_with_scenario_and_logs(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test description',
            'is_active' => true,
        ]);

        $run = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid-123',
            'status' => 'completed',
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(30),
        ]);

        $log1 = RunLog::create([
            'run_history_id' => $run->id,
            'step_number' => 1,
            'level' => 'info',
            'message' => 'Step 1 started',
            'context' => ['step' => 'login'],
        ]);

        $log2 = RunLog::create([
            'run_history_id' => $run->id,
            'step_number' => 2,
            'level' => 'success',
            'message' => 'Step 2 completed',
            'context' => ['response_time' => 150],
        ]);

        $response = $this->get(route('apimocker.runs.show', $run->id));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Runs/Show')
                ->where('run.id', (string) $run->id)
                ->where('run.run_uuid', 'test-uuid-123')
                ->where('run.status', 'completed')
                ->where('run.scenario.id', (string) $scenario->id)
                ->where('run.scenario.name', 'Test Scenario')
                ->has('run.logs', 2)
                ->where('run.logs.0.level', 'info')
                ->where('run.logs.0.message', 'Step 1 started')
                ->where('run.logs.1.level', 'success')
                ->where('run.logs.1.message', 'Step 2 completed')
        );
    }

    public function test_show_displays_run_without_logs(): void
    {
        $scenario = Scenario::create([
            'name' => 'Empty Run Scenario',
            'is_active' => true,
        ]);

        $run = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid-empty',
            'status' => 'pending',
            'started_at' => now(),
        ]);

        $response = $this->get(route('apimocker.runs.show', $run->id));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Runs/Show')
                ->where('run.id', (string) $run->id)
                ->where('run.run_uuid', 'test-uuid-empty')
                ->where('run.status', 'pending')
                ->has('run.logs', 0)
        );
    }

    public function test_show_returns_404_for_non_existent_run(): void
    {
        $response = $this->get(route('apimocker.runs.show', '999'));

        $response->assertNotFound();
    }

    public function test_show_includes_all_run_fields(): void
    {
        $scenario = Scenario::create([
            'name' => 'Complete Test Scenario',
            'is_active' => true,
        ]);

        $run = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'complete-test-uuid',
            'status' => 'completed',
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(30),
        ]);

        $response = $this->get(route('apimocker.runs.show', $run->id));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Runs/Show')
                ->has('run.id')
                ->has('run.run_uuid')
                ->has('run.status')
                ->has('run.scenario')
                ->has('run.logs')
                ->has('run.started_at')
                ->has('run.finished_at')
        );
    }

    public function test_show_sorts_logs_by_created_at(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'is_active' => true,
        ]);

        $run = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid',
            'status' => 'running',
        ]);

        // Create logs in reverse order
        $log2 = RunLog::create([
            'run_history_id' => $run->id,
            'step_number' => 2,
            'level' => 'info',
            'message' => 'Second log',
            'created_at' => now()->addMinutes(5),
        ]);

        $log1 = RunLog::create([
            'run_history_id' => $run->id,
            'step_number' => 1,
            'level' => 'info',
            'message' => 'First log',
            'created_at' => now(),
        ]);

        $response = $this->get(route('apimocker.runs.show', $run->id));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Runs/Show')
                ->where('run.logs.0.message', 'First log') // Earlier timestamp first
                ->where('run.logs.1.message', 'Second log')
        );
    }

    public function test_show_includes_log_context(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'is_active' => true,
        ]);

        $run = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid',
            'status' => 'running',
        ]);

        $complexContext = [
            'request' => [
                'method' => 'POST',
                'url' => '/api/users',
                'body' => ['name' => 'John Doe'],
            ],
            'response' => [
                'status' => 201,
                'data' => ['id' => 123],
            ],
        ];

        RunLog::create([
            'run_history_id' => $run->id,
            'step_number' => 1,
            'level' => 'info',
            'message' => 'API call completed',
            'context' => $complexContext,
        ]);

        $response = $this->get(route('apimocker.runs.show', $run->id));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Runs/Show')
                ->where('run.logs.0.context.request.method', 'POST')
                ->where('run.logs.0.context.response.status', 201)
        );
    }

    public function test_routes_are_properly_named(): void
    {
        $this->assertTrue(route('apimocker.runs.index') !== null);
        
        $scenario = Scenario::create(['name' => 'Test', 'is_active' => true]);
        $run = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid',
            'status' => 'pending',
        ]);
        
        $this->assertTrue(route('apimocker.runs.show', $run->id) !== null);
    }
}