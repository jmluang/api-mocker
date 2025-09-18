<?php

declare(strict_types=1);

namespace ApiMocker\Services\Runs;

use ApiMocker\Models\RunHistory;
use Illuminate\Database\Eloquent\Collection;

class RunRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(int $limit = 50): array
    {
        return RunHistory::query()
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (RunHistory $run): array => [
                'id' => (string) $run->getKey(),
                'run_uuid' => $run->run_uuid,
                'status' => $run->status,
                'scenario_id' => (string) $run->scenario_id,
                'started_at' => $run->started_at?->toDateTimeString(),
                'finished_at' => $run->finished_at?->toDateTimeString(),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function find(string $runId): array
    {
        $run = RunHistory::query()->with(['scenario', 'logs'])->findOrFail($runId);

        return [
            'id' => (string) $run->getKey(),
            'run_uuid' => $run->run_uuid,
            'status' => $run->status,
            'scenario' => [
                'id' => (string) $run->scenario->getKey(),
                'name' => $run->scenario->name,
            ],
            'logs' => $run->logs
                ->sortBy('created_at')
                ->map(fn ($log): array => [
                    'level' => $log->level,
                    'message' => $log->message,
                    'context' => $log->context,
                    'created_at' => $log->created_at?->toDateTimeString(),
                ])->values()->all(),
            'started_at' => $run->started_at?->toDateTimeString(),
            'finished_at' => $run->finished_at?->toDateTimeString(),
        ];
    }
}
