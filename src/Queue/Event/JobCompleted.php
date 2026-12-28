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
 * Dispatched when a job finishes successfully.
 *
 * Listeners can use this for cleanup, notifications, or chaining follow-up jobs.
 *
 * @tier 3 (infrastructure)
 */
final readonly class JobCompleted
{
    public function __construct(
        /** The unique job identifier (UUID) */
        public string $jobId,
        /** The queue the job was processed from */
        public string $queue,
        /** Fully-qualified class name of the job */
        public string $jobClass,
        /** Execution duration in seconds (float for sub-second precision) */
        public float $duration,
    ) {
    }
}
