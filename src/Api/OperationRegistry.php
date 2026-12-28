<?php

declare(strict_types=1);

namespace Xmf\Api;

final class OperationRegistry
{
    /** @var array<string, Operation> */
    private array $byName = [];

    /** @var array<string, Operation> */
    private array $byRoute = [];

    public function register(Operation $operation): void
    {
        if (isset($this->byName[$operation->name])) {
            throw new \LogicException("Duplicate API operation name '{$operation->name}'.");
        }
        $routeKey = $operation->routeKey();
        if (isset($this->byRoute[$routeKey])) {
            throw new \LogicException("Duplicate API operation route '{$routeKey}'.");
        }
        $this->byName[$operation->name] = $operation;
        $this->byRoute[$routeKey] = $operation;
    }

    public function get(string $name): Operation
    {
        return $this->byName[$name] ?? throw new \OutOfBoundsException("Unknown API operation '{$name}'.");
    }

    public function forRoute(HttpMethod $method, string $uriTemplate): ?Operation
    {
        return $this->byRoute[$method->value . ' ' . $uriTemplate] ?? null;
    }

    /** @return list<Operation> */
    public function all(): array
    {
        $operations = array_values($this->byName);
        usort($operations, static fn(Operation $left, Operation $right): int => $left->name <=> $right->name);

        return $operations;
    }
}
