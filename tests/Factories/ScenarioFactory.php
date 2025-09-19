<?php

declare(strict_types=1);

namespace ApiMocker\Tests\Factories;

use ApiMocker\Models\Scenario;

class ScenarioFactory
{
    /**
     * @param array<string, mixed> $attributes
     */
    public static function create(array $attributes = []): Scenario
    {
        $defaults = [
            'name' => 'Test Scenario ' . uniqid(),
            'description' => 'A test scenario for unit testing',
            'tags' => ['test', 'automated'],
            'is_active' => true,
        ];

        $attributes = array_merge($defaults, $attributes);

        return Scenario::create($attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createInactive(array $attributes = []): Scenario
    {
        return self::create(array_merge($attributes, ['is_active' => false]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createWithoutTags(array $attributes = []): Scenario
    {
        return self::create(array_merge($attributes, ['tags' => null]));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function createMinimal(array $attributes = []): Scenario
    {
        $defaults = [
            'name' => 'Minimal Scenario ' . uniqid(),
            'is_active' => true,
        ];

        $attributes = array_merge($defaults, $attributes);

        return Scenario::create($attributes);
    }

    /**
     * @param int $count
     * @param array<string, mixed> $attributes
     * @return array<int, Scenario>
     */
    public static function createMultiple(int $count, array $attributes = []): array
    {
        $scenarios = [];

        for ($i = 0; $i < $count; $i++) {
            $scenarios[] = self::create(array_merge($attributes, [
                'name' => "Test Scenario {$i} " . uniqid(),
            ]));
        }

        return $scenarios;
    }
}