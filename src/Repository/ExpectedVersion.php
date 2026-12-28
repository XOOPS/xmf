<?php

declare(strict_types=1);

namespace Xmf\Repository;

final readonly class ExpectedVersion
{
    public function __construct(public int $value)
    {
        if ($value < 0) {
            throw new \InvalidArgumentException('Expected versions cannot be negative.');
        }
    }
}
