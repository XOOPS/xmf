<?php

declare(strict_types=1);

namespace Xmf\Api;

final readonly class OperationRouter
{
    public function __construct(private OperationRegistry $operations)
    {
    }

    public function match(HttpMethod $method, string $path): ?OperationMatch
    {
        foreach ($this->orderedOperations() as $operation) {
            if ($operation->method !== $method) {
                continue;
            }
            $match = $this->matchPath($operation, $path);
            if ($match !== null) {
                return $match;
            }
        }

        return null;
    }

    /** @return list<HttpMethod> */
    public function allowedMethods(string $path): array
    {
        $methods = [];
        foreach ($this->orderedOperations() as $operation) {
            if ($this->matchPath($operation, $path) !== null) {
                $methods[$operation->method->value] = $operation->method;
            }
        }
        ksort($methods);

        return array_values($methods);
    }

    /** @return list<Operation> */
    private function orderedOperations(): array
    {
        $operations = $this->operations->all();
        usort($operations, static function (Operation $left, Operation $right): int {
            $leftVariables = substr_count($left->uriTemplate, '{');
            $rightVariables = substr_count($right->uriTemplate, '{');

            return [$leftVariables, $left->name] <=> [$rightVariables, $right->name];
        });

        return $operations;
    }

    private function matchPath(Operation $operation, string $path): ?OperationMatch
    {
        $names = [];
        $quoted = preg_quote($operation->uriTemplate, '#');
        $pattern = preg_replace_callback(
            '/\\\{([A-Za-z_][A-Za-z0-9_]*)\\\}/',
            static function (array $matches) use (&$names): string {
                $names[] = $matches[1];

                return '([^/]+)';
            },
            $quoted,
        );
        if ($pattern === null || preg_match('#^' . $pattern . '$#D', $path, $matches) !== 1) {
            return null;
        }

        $parameters = [];
        foreach ($names as $offset => $name) {
            $parameters[$name] = rawurldecode((string) ($matches[$offset + 1] ?? ''));
        }

        return new OperationMatch($operation, $parameters);
    }
}
