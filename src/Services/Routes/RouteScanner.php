<?php

declare(strict_types=1);

namespace ApiMocker\Services\Routes;

use ApiMocker\Services\Parameters\ParameterExtractor;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;

class RouteScanner
{
    public function __construct(
        private readonly Router $router,
        private readonly ParameterExtractor $parameters,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function discover(): array
    {
        return collect($this->router->getRoutes())
            ->filter(fn (Route $route): bool => $this->isCandidateRoute($route))
            ->map(fn (Route $route): array => $this->transformRoute($route))
            ->values()
            ->all();
    }

    protected function isCandidateRoute(Route $route): bool
    {
        if ($route->getActionName() === 'Closure') {
            return false;
        }

        return ! str_contains($route->uri(), '_ignition');
    }

    /**
     * @return array<string, mixed>
     */
    protected function transformRoute(Route $route): array
    {
        return [
            'name' => $route->getName(),
            'uri' => $route->uri(),
            'methods' => $this->normalizeMethods($route->methods()),
            'action' => $route->getActionName(),
            'middleware' => $this->normalizeMiddleware($route->gatherMiddleware()),
            'parameters' => $this->parameters->forRoute($route),
        ];
    }

    /**
     * @param array<int, string> $methods
     * @return array<int, string>
     */
    protected function normalizeMethods(array $methods): array
    {
        return collect($methods)
            ->reject(fn (string $method): bool => $method === 'HEAD')
            ->values()
            ->all();
    }

    /**
     * @param array<int, string> $middleware
     * @return array<int, string>
     */
    protected function normalizeMiddleware(array $middleware): array
    {
        return collect($middleware)->unique()->values()->all();
    }
}
