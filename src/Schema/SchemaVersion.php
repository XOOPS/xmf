<?php

declare(strict_types=1);

namespace Xmf\Schema;

final readonly class SchemaVersion implements \Stringable
{
    public function __construct(public int $value)
    {
        if ($value < 1) {
            throw new \InvalidArgumentException('Schema versions start at 1.');
        }
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
