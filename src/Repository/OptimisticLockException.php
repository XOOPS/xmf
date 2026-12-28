<?php

declare(strict_types=1);

namespace Xmf\Repository;

/** Somebody else has changed the record. The version is null when the record has none. */
final class OptimisticLockException extends \RuntimeException
{
    public function __construct(
        public readonly string $aggregateType,
        public readonly string $aggregateId,
        public readonly ?int $expectedVersion = null,
    ) {
        parent::__construct(
            $expectedVersion !== null
                ? "{$aggregateType} '{$aggregateId}' no longer has expected version {$expectedVersion}."
                : "{$aggregateType} '{$aggregateId}' was changed since it was read.",
        );
    }
}
