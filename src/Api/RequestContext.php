<?php

declare(strict_types=1);

namespace Xmf\Api;

final readonly class RequestContext
{
    /**
     * @param array<string, string> $routeParameters
     * @param array<string, mixed> $query
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $routeParameters = [],
        public array $query = [],
        public mixed $identity = null,
        public array $attributes = [],
        public ?string $correlationId = null,
    ) {
    }

    public function route(string $name): ?string
    {
        return $this->routeParameters[$name] ?? null;
    }

    public function attribute(string $name, mixed $default = null): mixed
    {
        return $this->attributes[$name] ?? $default;
    }
}
