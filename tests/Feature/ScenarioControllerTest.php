<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Feature;

use ApiMocker\Models\RunHistory;
use ApiMocker\Models\Scenario;
use ApiMocker\Models\ScenarioStep;
use ApiMocker\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ScenarioControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Skip auth middleware for testing
        $this->withoutMiddleware();
    }

    public function test_index_displays_scenarios_list(): void
    {
        $scenario1 = Scenario::create([
            'name' => 'First Scenario',
            'description' => 'First test scenario',
            'is_active' => true,
        ]);

        $scenario2 = Scenario::create([
            'name' => 'Second Scenario',
            'description' => 'Second test scenario',
            'is_active' => true,
        ]);

        $response = $this->get(route('apimocker.scenarios.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Scenarios/Index')
                ->has('scenarios', 2)
                ->where('scenarios.0.name', 'Second Scenario')
                ->where('scenarios.1.name', 'First Scenario')
        );
    }

    public function test_index_displays_empty_list_when_no_scenarios(): void
    {
        $response = $this->get(route('apimocker.scenarios.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Scenarios/Index')
                ->has('scenarios', 0)
        );
    }

    public function test_store_creates_new_scenario(): void
    {
        $data = [
            'name' => 'New Test Scenario',
            'description' => 'A brand new scenario for testing',
        ];

        $response = $this->post(route('apimocker.scenarios.store'), $data);

        $this->assertDatabaseHas('apimocker_scenarios', [
            'name' => 'New Test Scenario',
            'description' => 'A brand new scenario for testing',
        ]);

        $scenario = Scenario::where('name', 'New Test Scenario')->first();
        $response->assertRedirect(route('apimocker.scenarios.show', $scenario->id));
    }

    public function test_store_creates_scenario_without_description(): void
    {
        $data = [
            'name' => 'Minimal Scenario',
        ];

        $response = $this->post(route('apimocker.scenarios.store'), $data);

        $this->assertDatabaseHas('apimocker_scenarios', [
            'name' => 'Minimal Scenario',
            'description' => null,
        ]);

        $scenario = Scenario::where('name', 'Minimal Scenario')->first();
        $response->assertRedirect(route('apimocker.scenarios.show', $scenario->id));
    }

    public function test_store_validates_required_name(): void
    {
        $data = [
            'description' => 'Scenario without name',
        ];

        $response = $this->post(route('apimocker.scenarios.store'), $data);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('apimocker_scenarios', 0);
    }

    public function test_store_validates_name_max_length(): void
    {
        $data = [
            'name' => str_repeat('a', 121), // 121 characters, exceeds max of 120
            'description' => 'Test description',
        ];

        $response = $this->post(route('apimocker.scenarios.store'), $data);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('apimocker_scenarios', 0);
    }

    public function test_show_displays_scenario_with_steps(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test description',
            'tags' => ['test', 'api'],
            'is_active' => true,
        ]);

        $step = ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 1,
            'name' => 'Test Step',
            'http_method' => 'GET',
            'http_uri' => '/api/test',
            'assertions' => ['status' => 200],
        ]);

        $response = $this->get(route('apimocker.scenarios.show', $scenario->id));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Scenarios/Show')
                ->where('scenario.id', (string) $scenario->id)
                ->where('scenario.name', 'Test Scenario')
                ->where('scenario.description', 'Test description')
                ->has('steps', 1)
                ->where('steps.0.id', (string) $step->id)
                ->where('steps.0.name', 'Test Step')
                ->where('steps.0.method', 'GET')
                ->where('steps.0.uri', '/api/test')
        );
    }

    public function test_show_displays_scenario_without_steps(): void
    {
        $scenario = Scenario::create([
            'name' => 'Empty Scenario',
            'description' => 'No steps yet',
            'is_active' => true,
        ]);

        $response = $this->get(route('apimocker.scenarios.show', $scenario->id));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Scenarios/Show')
                ->where('scenario.id', (string) $scenario->id)
                ->where('scenario.name', 'Empty Scenario')
                ->has('steps', 0)
        );
    }

    public function test_show_returns_404_for_non_existent_scenario(): void
    {
        $response = $this->get(route('apimocker.scenarios.show', '999'));

        $response->assertNotFound();
    }

    public function test_update_redirects_to_show(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test description',
            'is_active' => true,
        ]);

        $data = [
            'name' => 'Updated Scenario',
            'description' => 'Updated description',
        ];

        $response = $this->put(route('apimocker.scenarios.update', $scenario->id), $data);

        $response->assertRedirect(route('apimocker.scenarios.show', $scenario->id));
    }

    public function test_run_executes_scenario_and_redirects_to_run_show(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test description',
            'is_active' => true,
        ]);

        ScenarioStep::create([
            'scenario_id' => $scenario->id,
            'sort_order' => 1,
            'name' => 'Test Step',
            'http_method' => 'GET',
            'http_uri' => '/api/test',
        ]);

        $response = $this->post(route('apimocker.scenarios.run', $scenario->id));

        $this->assertDatabaseHas('apimocker_run_histories', [
            'scenario_id' => $scenario->id,
            'status' => 'pending',
        ]);

        $runHistory = RunHistory::where('scenario_id', $scenario->id)->first();
        $response->assertRedirect(route('apimocker.runs.show', $runHistory->id));
    }

    public function test_run_sets_manual_trigger(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test description',
            'is_active' => true,
        ]);

        $response = $this->post(route('apimocker.scenarios.run', $scenario->id));

        $runHistory = RunHistory::where('scenario_id', $scenario->id)->first();
        $this->assertNotNull($runHistory);
        $this->assertEquals(['trigger' => 'manual'], $runHistory->meta);
    }

    public function test_run_returns_404_for_non_existent_scenario(): void
    {
        $response = $this->post(route('apimocker.scenarios.run', '999'));

        $response->assertNotFound();
    }

    public function test_dashboard_redirects_to_scenarios_index(): void
    {
        $response = $this->get(route('apimocker.dashboard'));

        $response->assertRedirect(route('apimocker.scenarios.index'));
    }

    public function test_routes_are_properly_named(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'is_active' => true,
        ]);

        $this->assertTrue(route('apimocker.dashboard') !== null);
        $this->assertTrue(route('apimocker.scenarios.index') !== null);
        $this->assertTrue(route('apimocker.scenarios.store') !== null);
        $this->assertTrue(route('apimocker.scenarios.show', $scenario->id) !== null);
        $this->assertTrue(route('apimocker.scenarios.update', $scenario->id) !== null);
        $this->assertTrue(route('apimocker.scenarios.run', $scenario->id) !== null);
    }
}