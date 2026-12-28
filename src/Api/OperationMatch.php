<?php

declare(strict_types=1);

namespace Xmf\Api;

final readonly class OperationMatch
{
    /** @param array<string, string> $routeParameters */
    public function __construct(
        public Operation $operation,
        public array $routeParameters = [],
    ) {
    }
}
