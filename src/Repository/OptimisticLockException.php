<?php

declare(strict_types=1);

namespace Xmf\Repository;

final class OptimisticLockException extends \RuntimeException
{
    public function __construct(
        public readonly string $aggregateType,
        public readonly string $aggregateId,
        public readonly int $expectedVersion,
    ) {
        parent::__construct(
            "{$aggregateType} '{$aggregateId}' no longer has expected version {$expectedVersion}.",
        );
    }
}
