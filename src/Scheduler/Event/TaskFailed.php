<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Scheduler\Event;

/**
 * Dispatched when a scheduled task throws an exception.
 *
 * @tier 1 (core)
 */
final readonly class TaskFailed
{
    public function __construct(
        /** Unique task name */
        public string $taskName,
        /** The exception that caused the failure */
        public \Throwable $exception,
        /** Execution duration before failure in seconds */
        public float $duration,
        /** When the failure occurred */
        public \DateTimeImmutable $failedAt,
    ) {
    }
}
