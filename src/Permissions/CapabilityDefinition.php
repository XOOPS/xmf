<?php

declare(strict_types=1);

namespace Xmf\Permissions;

final readonly class CapabilityDefinition
{
    public function __construct(
        public string $name,
        public string $label,
        public string $description = '',
        public bool $destructive = false,
    ) {
    }
}
