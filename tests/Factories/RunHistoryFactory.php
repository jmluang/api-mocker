<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Factories;

use ApiMocker\Models\RunHistory;
use ApiMocker\Models\Scenario;
use Illuminate\Support\Str;

class RunHistoryFactory
{
    /**
     * @param array<string, mixed> $attributes
     */
    public static function create(array $attributes = []): RunHistory
    {
        $defaults = [
            'scenario_id' => $attributes['scenario_id'] ?? ScenarioFactory::create()->id,
            'run_uuid' => (string) Str::uuid(),
            'status' => 'pending',
            'meta' => ['trigger' => 'manual'],
            'started_at' => now(),
            'finished_at' => null,
        ];

        $attributes = array_merge($defaults, $attributes);

        return RunHistory::create($attributes);
    }

    /**
     * @param Scenario $scenario
     * @param array<string, mixed> $attributes
     */
    public static function createForScenario(Scenario $scenario, array $attributes = []): RunHistory
    {
        return self::create(array_merge($attributes, ['scenario_id' => $scenario->id]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createCompleted(array $attributes = []): RunHistory
    {
        return self::create(array_merge($attributes, [
            'status' => 'completed',
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(30),
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createRunning(array $attributes = []): RunHistory
    {
        return self::create(array_merge($attributes, [
            'status' => 'running',
            'started_at' => now()->subMinutes(10),
            'finished_at' => null,
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createFailed(array $attributes = []): RunHistory
    {
        return self::create(array_merge($attributes, [
            'status' => 'failed',
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(45),
            'meta' => [
                'trigger' => 'manual',
                'error' => 'Step failed with status 500',
                'failed_step' => 2,
            ],
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createWebhookTriggered(array $attributes = []): RunHistory
    {
        return self::create(array_merge($attributes, [
            'meta' => ['trigger' => 'webhook', 'webhook_id' => 'webhook_123'],
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createScheduled(array $attributes = []): RunHistory
    {
        return self::create(array_merge($attributes, [
            'meta' => ['trigger' => 'schedule', 'cron' => '0 */6 * * *'],
        ]));
    }

    /**
     * @param int $count
     * @param array<string, mixed> $attributes
     * @return array<int, RunHistory>
     */
    public static function createMultiple(int $count, array $attributes = []): array
    {
        $runs = [];

        for ($i = 0; $i < $count; $i++) {
            $runs[] = self::create(array_merge($attributes, [
                'run_uuid' => (string) Str::uuid(),
            ]));
        }

        return $runs;
    }

    /**
     * @param Scenario $scenario
     * @param int $count
     * @param array<string, mixed> $baseAttributes
     * @return array<int, RunHistory>
     */
    public static function createMultipleForScenario(Scenario $scenario, int $count, array $baseAttributes = []): array
    {
        $runs = [];

        for ($i = 0; $i < $count; $i++) {
            $runs[] = self::create(array_merge($baseAttributes, [
                'scenario_id' => $scenario->id,
                'run_uuid' => (string) Str::uuid(),
                'started_at' => now()->subHours($count - $i),
            ]));
        }

        return $runs;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createWithCustomMeta(array $meta, array $attributes = []): RunHistory
    {
        return self::create(array_merge($attributes, ['meta' => $meta]));
    }

    /**
     * Create a run with specific timing
     * 
     * @param array<string, mixed> $attributes
     */
    public static function createWithTiming(\DateTimeInterface $startedAt, ?\DateTimeInterface $finishedAt = null, array $attributes = []): RunHistory
    {
        return self::create(array_merge($attributes, [
            'started_at' => $startedAt,
            'finished_at' => $finishedAt,
            'status' => $finishedAt ? 'completed' : 'running',
        ]));
    }
}