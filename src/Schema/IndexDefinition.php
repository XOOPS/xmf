<?php

declare(strict_types=1);

namespace Xmf\Schema;

final readonly class IndexDefinition
{
    /** @param non-empty-list<string> $fields */
    public function __construct(
        public string $name,
        public array $fields,
        public bool $unique = false,
    ) {
        if ($fields === []) {
            throw new \InvalidArgumentException('An index requires at least one field.');
        }
    }
}
