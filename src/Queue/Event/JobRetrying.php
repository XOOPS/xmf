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
 * Dispatched when a job fails but has remaining retry attempts.
 *
 * Listeners can use this for logging, progressive alerting (e.g.,
 * "warn on 2nd retry, page on 3rd"), or adjusting job parameters.
 *
 * @tier 3 (infrastructure)
 */
final readonly class JobRetrying
{
    public function __construct(
        /** The unique job identifier (UUID) */
        public string $jobId,
        /** The queue the job will be re-queued to */
        public string $queue,
        /** Fully-qualified class name of the job */
        public string $jobClass,
        /** Current attempt number (1-based, this is the attempt that just failed) */
        public int $attempt,
        /** Maximum retries configured for this job */
        public int $maxRetries,
        /** Seconds until the next attempt (backoff delay) */
        public int $backoffSeconds,
        /** The exception message from this attempt */
        public string $errorMessage,
    ) {
    }
}
