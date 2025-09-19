<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Unit\Models;

use ApiMocker\Models\RunHistory;
use ApiMocker\Models\RunLog;
use ApiMocker\Models\Scenario;
use ApiMocker\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RunHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_run_history_can_be_created(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $runHistory = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid-123',
            'status' => 'running',
            'meta' => ['environment' => 'testing'],
            'started_at' => now(),
        ]);

        $this->assertInstanceOf(RunHistory::class, $runHistory);
        $this->assertEquals($scenario->id, $runHistory->scenario_id);
        $this->assertEquals('test-uuid-123', $runHistory->run_uuid);
        $this->assertEquals('running', $runHistory->status);
        $this->assertEquals(['environment' => 'testing'], $runHistory->meta);
        $this->assertNotNull($runHistory->started_at);
    }

    public function test_run_history_has_correct_table_name(): void
    {
        $runHistory = new RunHistory();
        $this->assertEquals('apimocker_run_histories', $runHistory->getTable());
    }

    public function test_run_history_has_correct_fillable_attributes(): void
    {
        $runHistory = new RunHistory();
        $expected = [
            'scenario_id',
            'run_uuid',
            'status',
            'meta',
            'started_at',
            'finished_at',
        ];
        
        $this->assertEquals($expected, $runHistory->getFillable());
    }

    public function test_run_history_casts_attributes_correctly(): void
    {
        $runHistory = new RunHistory();
        $expected = [
            'meta' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
        
        $this->assertEquals($expected, $runHistory->getCasts());
    }

    public function test_run_history_belongs_to_scenario(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $runHistory = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid-123',
            'status' => 'pending',
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $runHistory->scenario());
        $this->assertEquals($scenario->id, $runHistory->scenario->id);
        $this->assertEquals($scenario->name, $runHistory->scenario->name);
    }

    public function test_run_history_has_logs_relationship(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $runHistory = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid-123',
            'status' => 'running',
        ]);

        $log = RunLog::create([
            'run_history_id' => $runHistory->id,
            'step_number' => 1,
            'level' => 'info',
            'message' => 'Step started',
            'context' => ['step' => 'test'],
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $runHistory->logs());
        $this->assertCount(1, $runHistory->logs);
        $this->assertEquals($log->id, $runHistory->logs->first()->id);
    }

    public function test_run_history_defaults_status_to_pending(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $runHistory = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid-123',
        ]);

        $this->assertEquals('pending', $runHistory->status);
    }

    public function test_run_history_can_have_different_statuses(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $statuses = ['pending', 'running', 'completed', 'failed'];

        foreach ($statuses as $status) {
            $runHistory = RunHistory::create([
                'scenario_id' => $scenario->id,
                'run_uuid' => "test-uuid-{$status}",
                'status' => $status,
            ]);

            $this->assertEquals($status, $runHistory->status);
        }
    }

    public function test_run_history_meta_can_be_null(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $runHistory = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid-123',
            'status' => 'pending',
        ]);

        $this->assertNull($runHistory->meta);
    }

    public function test_run_history_timestamps_can_be_null(): void
    {
        $scenario = Scenario::create([
            'name' => 'Test Scenario',
            'description' => 'Test',
            'is_active' => true,
        ]);

        $runHistory = RunHistory::create([
            'scenario_id' => $scenario->id,
            'run_uuid' => 'test-uuid-123',
            'status' => 'pending',
        ]);

        $this->assertNull($runHistory->started_at);
        $this->assertNull($runHistory->finished_at);
    }
}