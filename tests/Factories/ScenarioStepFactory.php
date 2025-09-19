<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Factories;

use ApiMocker\Models\Scenario;
use ApiMocker\Models\ScenarioStep;

class ScenarioStepFactory
{
    /**
     * @param array<string, mixed> $attributes
     */
    public static function create(array $attributes = []): ScenarioStep
    {
        $defaults = [
            'scenario_id' => $attributes['scenario_id'] ?? ScenarioFactory::create()->id,
            'sort_order' => $attributes['sort_order'] ?? 1,
            'name' => 'Test Step ' . uniqid(),
            'http_method' => 'GET',
            'http_uri' => '/api/test',
            'request_headers' => ['Content-Type' => 'application/json'],
            'request_payload' => ['test' => 'data'],
            'assertions' => ['status' => 200],
            'extractions' => ['id' => '$.data.id'],
            'is_optional' => false,
        ];

        $attributes = array_merge($defaults, $attributes);

        return ScenarioStep::create($attributes);
    }

    /**
     * @param Scenario $scenario
     * @param array<string, mixed> $attributes
     */
    public static function createForScenario(Scenario $scenario, array $attributes = []): ScenarioStep
    {
        return self::create(array_merge($attributes, ['scenario_id' => $scenario->id]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createGetRequest(array $attributes = []): ScenarioStep
    {
        return self::create(array_merge($attributes, [
            'http_method' => 'GET',
            'request_payload' => null,
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createPostRequest(array $attributes = []): ScenarioStep
    {
        return self::create(array_merge($attributes, [
            'http_method' => 'POST',
            'request_payload' => ['name' => 'test', 'email' => 'test@example.com'],
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createOptional(array $attributes = []): ScenarioStep
    {
        return self::create(array_merge($attributes, ['is_optional' => true]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createMinimal(array $attributes = []): ScenarioStep
    {
        $defaults = [
            'scenario_id' => $attributes['scenario_id'] ?? ScenarioFactory::create()->id,
            'name' => 'Minimal Step ' . uniqid(),
            'http_method' => 'GET',
            'http_uri' => '/api/minimal',
        ];

        $attributes = array_merge($defaults, $attributes);

        return ScenarioStep::create($attributes);
    }

    /**
     * @param Scenario $scenario
     * @param int $count
     * @param array<string, mixed> $baseAttributes
     * @return array<int, ScenarioStep>
     */
    public static function createMultipleForScenario(Scenario $scenario, int $count, array $baseAttributes = []): array
    {
        $steps = [];

        for ($i = 0; $i < $count; $i++) {
            $steps[] = self::create(array_merge($baseAttributes, [
                'scenario_id' => $scenario->id,
                'sort_order' => $i + 1,
                'name' => "Step {$i} " . uniqid(),
                'http_uri' => "/api/step/{$i}",
            ]));
        }

        return $steps;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createWithComplexAssertions(array $attributes = []): ScenarioStep
    {
        return self::create(array_merge($attributes, [
            'assertions' => [
                'status' => 200,
                'json_path' => '$.data.id',
                'response_time' => 500,
                'headers' => ['Content-Type' => 'application/json'],
                'business_code' => 0,
            ],
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createWithExtractions(array $attributes = []): ScenarioStep
    {
        return self::create(array_merge($attributes, [
            'extractions' => [
                'user_id' => '$.data.user.id',
                'token' => '$.data.access_token',
                'session_id' => '$.session.id',
                'pagination_total' => '$.meta.pagination.total',
            ],
        ]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createApiCall(string $method, string $uri, array $attributes = []): ScenarioStep
    {
        return self::create(array_merge($attributes, [
            'http_method' => strtoupper($method),
            'http_uri' => $uri,
        ]));
    }
}