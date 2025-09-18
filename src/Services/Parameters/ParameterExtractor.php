<?php

declare(strict_types=1);

namespace ApiMocker\Services\Parameters;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;

class ParameterExtractor
{
    public function __construct(
        private readonly Container $container,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forRoute(Route $route): array
    {
        $action = $route->getActionName();

        if ($action === 'Closure') {
            return [];
        }

        if (! str_contains($action, '@')) {
            return [];
        }

        [$class, $method] = explode('@', $action);

        try {
            return $this->forController($class, $method);
        } catch (ReflectionException) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forController(string $class, string $method): array
    {
        $reflection = new ReflectionMethod($class, $method);

        $candidates = $this->extractFromValidationCalls($reflection);
        if ($candidates !== []) {
            return $candidates;
        }

        $candidates = $this->extractFromDocblock($reflection);
        if ($candidates !== []) {
            return $candidates;
        }

        return $this->extractFromSignature($reflection);
    }

    /**
     * TODO: parse method body to detect validate()/validated() rules and request->input().
     *
     * @return array<int, array<string, mixed>>
     */
    protected function extractFromValidationCalls(ReflectionMethod $method): array
    {
        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function extractFromDocblock(ReflectionMethod $method): array
    {
        $comment = $method->getDocComment();

        if ($comment === false) {
            return [];
        }

        $parameters = [];

        if (preg_match_all('/@param\s+([^\s]+)\s+\$([^\s]+)\s*(.*)$/m', $comment, $matches, PREG_SET_ORDER) === 0) {
            return [];
        }

        foreach ($matches as $match) {
            $type = $match[1] ?? null;
            $name = $match[2] ?? null;
            $description = trim($match[3] ?? '');

            if ($name === null) {
                continue;
            }

            $parameters[] = [
                'name' => $name,
                'type' => $type,
                'description' => $description,
                'required' => true,
                'source' => 'phpdoc',
                'default' => null,
            ];
        }

        return $parameters;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function extractFromSignature(ReflectionMethod $method): array
    {
        $parameters = [];

        foreach ($method->getParameters() as $parameter) {
            if ($this->shouldSkipParameter($parameter)) {
                continue;
            }

            $parameters[] = [
                'name' => $parameter->getName(),
                'type' => $this->resolveParameterType($parameter),
                'description' => '',
                'required' => ! $parameter->isOptional(),
                'source' => 'signature',
                'default' => $parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null,
            ];
        }

        return $parameters;
    }

    protected function shouldSkipParameter(ReflectionParameter $parameter): bool
    {
        $type = $parameter->getType();

        if ($type instanceof ReflectionNamedType) {
            $className = $type->getName();

            if ($className === Request::class) {
                return true;
            }

            if (class_exists($className)) {
                $reflection = new ReflectionClass($className);

                if ($reflection->isSubclassOf(Request::class)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function resolveParameterType(ReflectionParameter $parameter): ?string
    {
        $type = $parameter->getType();

        if ($type instanceof ReflectionNamedType) {
            return $type->getName();
        }

        return null;
    }
}
