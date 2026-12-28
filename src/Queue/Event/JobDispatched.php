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

namespace Xmf\Queue\Event;

/**
 * Dispatched when a job is pushed onto the queue.
 *
 * Listeners can use this for logging, metrics, or quota enforcement.
 *
 * @tier 3 (infrastructure)
 */
final readonly class JobDispatched
{
    public function __construct(
        /** The unique job identifier (UUID) */
        public string $jobId,
        /** The queue name the job was pushed to */
        public string $queue,
        /** Fully-qualified class name of the job */
        public string $jobClass,
        /** Unix timestamp when the job becomes available (0 = immediate) */
        public int $availableAt = 0,
    ) {
    }
}
