<?php

declare(strict_types=1);

namespace ApiMocker\Support;

use ApiMocker\Services\Parameters\ParameterExtractor;
use ApiMocker\Services\Routes\RouteScanner;
use ApiMocker\Services\Scenarios\ScenarioExecutor;
use Illuminate\Contracts\Container\Container;

class ApiMocker
{
    public const VERSION = '0.1.0-dev';

    public function __construct(
        private readonly Container $container,
    ) {
    }

    public function routes(): RouteScanner
    {
        return $this->container->make(RouteScanner::class);
    }

    public function parameters(): ParameterExtractor
    {
        return $this->container->make(ParameterExtractor::class);
    }

    public function executor(): ScenarioExecutor
    {
        return $this->container->make(ScenarioExecutor::class);
    }
}
