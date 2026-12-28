<?php

declare(strict_types=1);

namespace Xmf\Schema;

final readonly class AccessHint
{
    public function __construct(
        public bool $apiReadable = false,
        public bool $apiWritable = false,
        public bool $formVisible = false,
        public bool $sensitive = false,
        public ?string $readCapability = null,
        public ?string $writeCapability = null,
    ) {
        if ($sensitive && $apiReadable) {
            throw new \InvalidArgumentException('Sensitive fields cannot be public API output.');
        }
        foreach ([$readCapability, $writeCapability] as $capability) {
            if ($capability !== null && preg_match('/^[a-z][a-z0-9_.-]*$/D', $capability) !== 1) {
                throw new \InvalidArgumentException('Schema capabilities must be stable lowercase identifiers.');
            }
        }
    }
}
