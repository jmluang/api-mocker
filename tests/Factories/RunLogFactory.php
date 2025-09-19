<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Factories;

use ApiMocker\Models\RunHistory;
use ApiMocker\Models\RunLog;

class RunLogFactory
{
    /**
     * @param array<string, mixed> $attributes
     */
    public static function create(array $attributes = []): RunLog
    {
        $defaults = [
            'run_history_id' => $attributes['run_history_id'] ?? RunHistoryFactory::create()->id,
            'step_number' => $attributes['step_number'] ?? 1,
            'level' => 'info',
            'message' => 'Test log message ' . uniqid(),
            'context' => ['test' => 'context'],
        ];

        $attributes = array_merge($defaults, $attributes);

        return RunLog::create($attributes);
    }

    /**
     * @param RunHistory $runHistory
     * @param array<string, mixed> $attributes
     */
    public static function createForRun(RunHistory $runHistory, array $attributes = []): RunLog
    {
        return self::create(array_merge($attributes, ['run_history_id' => $runHistory->id]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createInfo(array $attributes = []): RunLog
    {
        return self::create(array_merge($attributes, [
            'level' => 'info',
            'message' => 'Information log message',
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createError(array $attributes = []): RunLog
    {
        return self::create(array_merge($attributes, [
            'level' => 'error',
            'message' => 'Error occurred during step execution',
            'context' => [
                'error' => 'HTTP 500 Internal Server Error',
                'url' => '/api/users',
                'method' => 'POST',
            ],
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createWarning(array $attributes = []): RunLog
    {
        return self::create(array_merge($attributes, [
            'level' => 'warning',
            'message' => 'Warning: Slow response time detected',
            'context' => [
                'response_time_ms' => 5000,
                'threshold_ms' => 1000,
            ],
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createDebug(array $attributes = []): RunLog
    {
        return self::create(array_merge($attributes, [
            'level' => 'debug',
            'message' => 'Debug information',
            'context' => [
                'step_data' => ['variable' => 'value'],
                'internal_state' => 'processing',
            ],
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createWithHttpContext(array $attributes = []): RunLog
    {
        return self::create(array_merge($attributes, [
            'level' => 'info',
            'message' => 'HTTP request completed',
            'context' => [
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
                    'time_ms' => 150,
                ],
            ],
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createWithAssertion(array $attributes = []): RunLog
    {
        return self::create(array_merge($attributes, [
            'level' => 'info',
            'message' => 'Assertion passed',
            'context' => [
                'assertion' => 'status_code',
                'expected' => 200,
                'actual' => 200,
                'result' => 'pass',
            ],
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createWithExtraction(array $attributes = []): RunLog
    {
        return self::create(array_merge($attributes, [
            'level' => 'info',
            'message' => 'Variable extracted successfully',
            'context' => [
                'variable_name' => 'user_id',
                'expression' => '$.data.id',
                'extracted_value' => '123',
            ],
        ]));
    }

    /**
     * @param RunHistory $runHistory
     * @param int $count
     * @param array<string, mixed> $baseAttributes
     * @return array<int, RunLog>
     */
    public static function createMultipleForRun(RunHistory $runHistory, int $count, array $baseAttributes = []): array
    {
        $logs = [];

        for ($i = 0; $i < $count; $i++) {
            $logs[] = self::create(array_merge($baseAttributes, [
                'run_history_id' => $runHistory->id,
                'step_number' => $i + 1,
                'message' => "Step {$i} log message",
                'created_at' => now()->addSeconds($i),
            ]));
        }

        return $logs;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createMinimal(array $attributes = []): RunLog
    {
        $defaults = [
            'run_history_id' => $attributes['run_history_id'] ?? RunHistoryFactory::create()->id,
            'step_number' => 1,
            'level' => 'info',
            'message' => 'Minimal log message',
        ];

        $attributes = array_merge($defaults, $attributes);

        return RunLog::create($attributes);
    }

    /**
     * Create a log with custom context
     * 
     * @param array<string, mixed> $context
     * @param array<string, mixed> $attributes
     */
    public static function createWithContext(array $context, array $attributes = []): RunLog
    {
        return self::create(array_merge($attributes, ['context' => $context]));
    }

    /**
     * Create logs with different levels for testing
     * 
     * @param RunHistory $runHistory
     * @return array<int, RunLog>
     */
    public static function createWithAllLevels(RunHistory $runHistory): array
    {
        return [
            self::createDebug(['run_history_id' => $runHistory->id, 'step_number' => 1]),
            self::createInfo(['run_history_id' => $runHistory->id, 'step_number' => 2]),
            self::createWarning(['run_history_id' => $runHistory->id, 'step_number' => 3]),
            self::createError(['run_history_id' => $runHistory->id, 'step_number' => 4]),
        ];
    }
}