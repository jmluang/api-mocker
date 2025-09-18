<?php

declare(strict_types=1);

namespace ApiMocker\Services\Scenarios;

use ApiMocker\Models\RunHistory;
use ApiMocker\Models\Scenario;
use Illuminate\Support\Str;

class ScenarioExecutor
{
    public function __construct(
        private readonly ScenarioRepository $scenarios,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(string $scenarioId, array $options = []): array
    {
        $scenario = Scenario::query()->with('steps')->findOrFail($scenarioId);

        $run = RunHistory::query()->create([
            'scenario_id' => $scenario->getKey(),
            'run_uuid' => (string) Str::uuid(),
            'status' => 'pending',
            'meta' => [
                'trigger' => $options['trigger'] ?? 'manual',
            ],
            'started_at' => now(),
        ]);

        // TODO: iterate scenario steps, dispatch HTTP requests via HttpKernel, capture assertions & logs.

        return [
            'run_id' => (string) $run->getKey(),
            'run_uuid' => $run->run_uuid,
            'status' => $run->status,
            'started_at' => $run->started_at?->toDateTimeString(),
            'logs' => [],
            'scenario' => [
                'id' => (string) $scenario->getKey(),
                'name' => $scenario->name,
                'step_count' => $scenario->steps->count(),
            ],
        ];
    }
}
