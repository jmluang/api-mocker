<?php

declare(strict_types=1);

namespace ApiMocker\Tests;

use ApiMocker\Providers\ApiMockerServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            ApiMockerServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->runPackageMigrations();
    }

    protected function runPackageMigrations(): void
    {
        $migrationFile = __DIR__ . '/../database/migrations/0001_01_01_000000_create_apimocker_tables.php';
        
        if (file_exists($migrationFile)) {
            $migration = require $migrationFile;
            $migration->up();
        }
    }
}