<?php

declare(strict_types=1);

namespace ApiMocker\Services\Scenarios;

use ApiMocker\Models\Scenario;

class ScenarioRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(): array
    {
        return Scenario::query()
            ->orderByDesc('updated_at')
            ->get(['id', 'name', 'updated_at'])
            ->map(fn (Scenario $scenario): array => [
                'id' => (string) $scenario->getKey(),
                'name' => $scenario->name,
                'updated_at' => $scenario->updated_at?->toDateTimeString(),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function create(array $payload): string
    {
        $scenario = Scenario::query()->create([
            'name' => $payload['name'],
            'description' => $payload['description'] ?? null,
        ]);

        return (string) $scenario->getKey();
    }

    /**
     * @return array<string, mixed>
     */
    public function find(string $scenarioId): array
    {
        $scenario = Scenario::query()->with('steps')->findOrFail($scenarioId);

        return [
            'id' => (string) $scenario->getKey(),
            'name' => $scenario->name,
            'description' => $scenario->description,
            'tags' => $scenario->tags,
            'is_active' => $scenario->is_active,
            'steps' => $scenario->steps->map(fn ($step): array => [
                'id' => (string) $step->getKey(),
                'name' => $step->name,
                'method' => $step->http_method,
                'uri' => $step->http_uri,
                'sort_order' => $step->sort_order,
                'assertions' => $step->assertions,
            ])->all(),
        ];
    }
}
