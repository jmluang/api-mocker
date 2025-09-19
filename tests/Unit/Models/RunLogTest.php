<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Unit\Models;

use ApiMocker\Models\RunHistory;
use ApiMocker\Models\RunLog;
use ApiMocker\Models\Scenario;
use ApiMocker\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RunLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_run_log_can_be_created(): void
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

        $runLog = RunLog::create([
            'run_history_id' => $runHistory->id,
            'step_number' => 1,
            'level' => 'info',
            'message' => 'Test step started',
            'context' => ['url' => '/api/test', 'method' => 'GET'],
        ]);

        $this->assertInstanceOf(RunLog::class, $runLog);
        $this->assertEquals($runHistory->id, $runLog->run_history_id);
        $this->assertEquals(1, $runLog->step_number);
        $this->assertEquals('info', $runLog->level);
        $this->assertEquals('Test step started', $runLog->message);
        $this->assertEquals(['url' => '/api/test', 'method' => 'GET'], $runLog->context);
    }

    public function test_run_log_has_correct_table_name(): void
    {
        $runLog = new RunLog();
        $this->assertEquals('apimocker_run_logs', $runLog->getTable());
    }

    public function test_run_log_has_correct_fillable_attributes(): void
    {
        $runLog = new RunLog();
        $expected = [
            'run_history_id',
            'step_number',
            'level',
            'message',
            'context',
        ];
        
        $this->assertEquals($expected, $runLog->getFillable());
    }

    public function test_run_log_casts_attributes_correctly(): void
    {
        $runLog = new RunLog();
        $expected = [
            'context' => 'array',
        ];
        
        $this->assertEquals($expected, $runLog->getCasts());
    }

    public function test_run_log_belongs_to_run_history(): void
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

        $runLog = RunLog::create([
            'run_history_id' => $runHistory->id,
            'step_number' => 1,
            'level' => 'info',
            'message' => 'Test message',
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $runLog->run());
        $this->assertEquals($runHistory->id, $runLog->run->id);
        $this->assertEquals($runHistory->run_uuid, $runLog->run->run_uuid);
    }

    public function test_run_log_defaults_level_to_info(): void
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

        $runLog = RunLog::create([
            'run_history_id' => $runHistory->id,
            'step_number' => 1,
            'message' => 'Test message',
        ]);

        $this->assertEquals('info', $runLog->level);
    }

    public function test_run_log_supports_different_levels(): void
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

        $levels = ['debug', 'info', 'warning', 'error'];

        foreach ($levels as $level) {
            $runLog = RunLog::create([
                'run_history_id' => $runHistory->id,
                'step_number' => 1,
                'level' => $level,
                'message' => "Test {$level} message",
            ]);

            $this->assertEquals($level, $runLog->level);
        }
    }

    public function test_run_log_context_can_be_null(): void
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

        $runLog = RunLog::create([
            'run_history_id' => $runHistory->id,
            'step_number' => 1,
            'level' => 'info',
            'message' => 'Test message',
        ]);

        $this->assertNull($runLog->context);
    }

    public function test_run_log_can_store_complex_context(): void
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

        $complexContext = [
            'request' => [
                'method' => 'POST',
                'url' => '/api/users',
                'headers' => ['Content-Type' => 'application/json'],
                'body' => ['name' => 'John Doe', 'email' => 'john@example.com'],
            ],
            'response' => [
                'status' => 201,
                'headers' => ['Location' => '/api/users/123'],
                'body' => ['id' => 123, 'name' => 'John Doe'],
            ],
            'timing' => ['duration' => 150],
        ];

        $runLog = RunLog::create([
            'run_history_id' => $runHistory->id,
            'step_number' => 1,
            'level' => 'info',
            'message' => 'User created successfully',
            'context' => $complexContext,
        ]);

        $this->assertEquals($complexContext, $runLog->context);
        $this->assertEquals('POST', $runLog->context['request']['method']);
        $this->assertEquals(201, $runLog->context['response']['status']);
    }
}