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

namespace Xmf\Queue;

use Xmf\Container\Container;

/**
 * Contract for all queueable jobs.
 *
 * Jobs encapsulate a unit of work that should be processed asynchronously
 * (or deferred to a cron cycle). Implementations must be serializable
 * because the QueueRunner stores them in a database table.
 *
 * Configuration is optional via the #[QueuedJob] attribute on the class.
 * Without the attribute, sensible defaults apply (queue: 'default', retries: 1, timeout: 60).
 *
 * Usage:
 *   $queue->push(new SendWelcomeEmail($user));
 *   $queue->later(300, new GenerateThumbnail($image)); // delay 5 minutes
 *
 * @tier 3 (infrastructure)
 * @source Laravel Queues concept, adapted for XOOPS (database-backed, no Redis/SQS required)
 * @requires Container (for dependency injection during handle())
 */
interface JobInterface
{
    /**
     * Execute the job.
     *
     * The Container is provided for resolving dependencies (e.g., fetching
     * a mailer service, a file handler, etc.) without requiring them
     * in the job's constructor (which must be serializable).
     */
    public function handle(Container $c): void;

    /**
     * Unique identifier for this job instance.
     *
     * Used for deduplication and status tracking. Default implementation
     * can return spl_object_id or a UUID.
     */
    public function getId(): string;
}
