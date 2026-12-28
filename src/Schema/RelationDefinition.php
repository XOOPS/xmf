<?php

declare(strict_types=1);

namespace Xmf\Schema;

final readonly class RelationDefinition
{
    public function __construct(
        public string $name,
        public string $localField,
        public string $targetSchema,
        public string $targetField,
        public bool $collection = false,
        public string $onDelete = 'RESTRICT',
    ) {
        if (!in_array($onDelete, ['RESTRICT', 'CASCADE', 'SET NULL'], true)) {
            throw new \InvalidArgumentException('Relation delete behavior must be RESTRICT, CASCADE, or SET NULL.');
        }
    }
}
