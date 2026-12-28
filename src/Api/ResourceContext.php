<?php

declare(strict_types=1);

namespace Xmf\Api;

final readonly class ResourceContext
{
    /** @param array<string, mixed> $attributes */
    public function __construct(
        public Operation $operation,
        public mixed $identity = null,
        public array $attributes = [],
    ) {
    }
}
