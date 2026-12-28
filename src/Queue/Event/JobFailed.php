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
 * Dispatched when a job exhausts all retry attempts and is marked failed.
 *
 * Listeners should use this for alerting, dead-letter logging, or
 * triggering compensating actions.
 *
 * @tier 3 (infrastructure)
 */
final readonly class JobFailed
{
    public function __construct(
        /** The unique job identifier (UUID) */
        public string $jobId,
        /** The queue the job was being processed from */
        public string $queue,
        /** Fully-qualified class name of the job */
        public string $jobClass,
        /** The exception message from the final attempt */
        public string $errorMessage,
        /** The exception class name from the final attempt */
        public string $errorClass,
        /** Total attempts made before declaring failure */
        public int $attempts,
    ) {
    }
}
