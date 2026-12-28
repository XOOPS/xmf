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
use Xmf\Event\EventBus;
use Xmf\Queue\Event\JobCompleted;
use Xmf\Queue\Event\JobFailed;
use Xmf\Queue\Event\JobRetrying;
use Xmf\Security\Serializer;

/**
 * Worker that dequeues and executes pending jobs.
 *
 * Designed to be triggered by XOOPS cron (one-shot mode) or run
 * as a long-lived process (daemon mode) if the hosting environment
 * supports it. Most XOOPS installations will use cron mode.
 *
 * Lifecycle:
 *   1. Claim next pending job (UPDATE ... SET status='running', reserved_at=NOW)
 *   2. Deserialize payload → JobInterface instance
 *   3. Read #[QueuedJob] attribute for timeout/retries
 *   4. Execute handle(Container)
 *   5. On success: mark 'completed', dispatch JobCompleted event
 *   6. On failure: increment attempts, check retries
 *      - Under limit: mark 'pending' with backoff delay, dispatch JobRetrying
 *      - Over limit: mark 'failed', dispatch JobFailed
 *
 * Usage (cron mode — process up to 10 jobs per invocation):
 *   $runner = new QueueRunner($db, $container, $eventBus);
 *   $runner->run(limit: 10);
 *
 * Usage (daemon mode — process indefinitely with 1s sleep between polls):
 *   $runner->daemon(sleep: 1);
 *
 * @tier 3 (infrastructure)
 * @requires Container, EventBus, XoopsDatabase
 */
class QueueRunner
{
    private const TABLE = 'xmf_queue_jobs';

    private bool $shouldStop = false;

    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly Container $container,
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    /**
     * Process the next pending job from the given queue.
     *
     * Claims the job atomically (prevents double-processing in
     * multi-cron scenarios), deserializes, executes, and updates status.
     *
     * @param string|null $queue Queue name filter, or null for any queue
     * @return bool True if a job was processed, false if queue was empty
     */
    public function processNext(?string $queue = null): bool
    {
        $row = $this->claimNextJob($queue);
        if ($row === null) {
            return false;
        }

        /** @var string $jobId */
        $jobId = $row['job_id'];
        /** @var string $jobClass */
        $jobClass = $row['job_class'];
        /** @var string $queueName */
        $queueName = $row['queue'];
        /** @var int $rowId */
        $rowId = $row['id'];
        /** @var int $attempts */
        $attempts = $row['attempts'];
        /** @var int $maxRetries */
        $maxRetries = $row['max_retries'];

        /** @var string $payload */
        $payload = $row['payload'];
        $job = $this->deserialize($payload, $jobClass);
        if ($job === null) {
            $this->markFailed($rowId, 'Failed to deserialize job payload');
            $this->eventBus?->dispatch(new JobFailed(
                jobId: $jobId,
                queue: $queueName,
                jobClass: $jobClass,
                errorMessage: 'Failed to deserialize job payload',
                errorClass: \RuntimeException::class,
                attempts: $attempts,
            ));
            return true;
        }

        $config = $this->readAttribute($job);
        $startTime = microtime(true);

        try {
            $job->handle($this->container);
            $duration = microtime(true) - $startTime;

            $this->markCompleted($rowId);
            $this->eventBus?->dispatch(new JobCompleted(
                jobId: $jobId,
                queue: $queueName,
                jobClass: $jobClass,
                duration: $duration,
            ));
        } catch (\Throwable $e) {
            $newAttempts = $attempts + 1;

            if ($newAttempts < $maxRetries) {
                $availableAt = time() + $config->backoff;
                $this->markRetrying($rowId, $newAttempts, $availableAt, $e->getMessage());
                $this->eventBus?->dispatch(new JobRetrying(
                    jobId: $jobId,
                    queue: $queueName,
                    jobClass: $jobClass,
                    attempt: $newAttempts,
                    maxRetries: $maxRetries,
                    backoffSeconds: $config->backoff,
                    errorMessage: $e->getMessage(),
                ));
            } else {
                $this->markFailed($rowId, $e->getMessage());
                $this->eventBus?->dispatch(new JobFailed(
                    jobId: $jobId,
                    queue: $queueName,
                    jobClass: $jobClass,
                    errorMessage: $e->getMessage(),
                    errorClass: $e::class,
                    attempts: $newAttempts,
                ));
            }
        }

        return true;
    }

    /**
     * Process up to $limit jobs in a single invocation.
     *
     * Ideal for cron mode: `$runner->run(limit: 10)` processes at most
     * 10 jobs, then returns control so the cron process can exit.
     *
     * @param int         $limit Maximum jobs to process (0 = unlimited)
     * @param string|null $queue Queue name filter
     * @return int Number of jobs actually processed
     */
    public function run(int $limit = 0, ?string $queue = null): int
    {
        $processed = 0;

        while (!$this->shouldStop) {
            if ($limit > 0 && $processed >= $limit) {
                break;
            }

            if (!$this->processNext($queue)) {
                break;
            }

            $processed++;
        }

        return $processed;
    }

    /**
     * Run as a long-lived daemon, polling for jobs continuously.
     *
     * Sleeps $sleep seconds between polls when the queue is empty.
     * Call stop() from a signal handler or event listener to break the loop.
     *
     * Not recommended for typical shared hosting. Intended for
     * environments where a supervisor (systemd, Docker) manages the process.
     *
     * @param int         $sleep Seconds to sleep when queue is empty
     * @param string|null $queue Queue name filter
     */
    public function daemon(int $sleep = 1, ?string $queue = null): void
    {
        $this->shouldStop = false;

        while ($this->shouldContinue()) {
            if (!$this->processNext($queue)) {
                sleep($sleep);
            }
        }
    }

    private function shouldContinue(): bool
    {
        return !$this->shouldStop;
    }

    /**
     * Signal the daemon loop to stop after the current job completes.
     *
     * Safe to call from a PCNTL signal handler:
     *   pcntl_signal(SIGTERM, fn() => $runner->stop());
     */
    public function stop(): void
    {
        $this->shouldStop = true;
    }

    /**
     * Retry a specific failed job by resetting its status to 'pending'.
     *
     * Useful for manual intervention when a job exhausted its retries
     * but the underlying issue has been fixed.
     *
     * @param string $jobId The job UUID from the queue table
     * @return bool True if the job was found and reset
     */
    public function retry(string $jobId): bool
    {
        $table = $this->db->prefix(self::TABLE);
        $now = time();
        $sql = "UPDATE `{$table}` SET `status` = 'pending', `available_at` = {$now}, "
             . "`reserved_at` = NULL, `error_message` = NULL "
             . "WHERE `job_id` = " . $this->db->quote($jobId) . " AND `status` = 'failed'";

        $this->db->exec($sql);

        return $this->db->getAffectedRows() > 0;
    }

    /**
     * Claim the next available pending job atomically.
     *
     * @return array<string, mixed>|null The job row, or null if none available
     */
    private function claimNextJob(?string $queue): ?array
    {
        $table = $this->db->prefix(self::TABLE);
        $now = time();

        $sql = "SELECT * FROM `{$table}` WHERE `status` = 'pending' AND `available_at` <= {$now}";
        if ($queue !== null) {
            $sql .= " AND `queue` = " . $this->db->quote($queue);
        }
        $sql .= " ORDER BY `id` ASC LIMIT 1";

        $result = $this->db->query($sql);
        if ($result === false) {
            return null;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, mixed> $row */
        /** @var int $rowId */
        $rowId = $row['id'];
        $updateSql = "UPDATE `{$table}` SET `status` = 'running', `reserved_at` = {$now} "
                    . "WHERE `id` = {$rowId} AND `status` = 'pending'";
        $this->db->exec($updateSql);

        if ($this->db->getAffectedRows() === 0) {
            return null;
        }

        return $row;
    }

    private function markCompleted(int $rowId): void
    {
        $table = $this->db->prefix(self::TABLE);
        $now = time();
        $sql = "UPDATE `{$table}` SET `status` = 'completed', `completed_at` = {$now} WHERE `id` = {$rowId}";
        $this->db->exec($sql);
    }

    private function markFailed(int $rowId, string $errorMessage): void
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "UPDATE `{$table}` SET `status` = 'failed', `error_message` = "
             . $this->db->quote($errorMessage) . " WHERE `id` = {$rowId}";
        $this->db->exec($sql);
    }

    private function markRetrying(int $rowId, int $attempts, int $availableAt, string $errorMessage): void
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "UPDATE `{$table}` SET `status` = 'pending', `attempts` = {$attempts}, "
             . "`available_at` = {$availableAt}, `reserved_at` = NULL, "
             . "`error_message` = " . $this->db->quote($errorMessage) . " WHERE `id` = {$rowId}";
        $this->db->exec($sql);
    }

    private function deserialize(string $payload, string $jobClass): ?JobInterface
    {
        try {
            if ($jobClass === '' || !class_exists($jobClass)) {
                return null;
            }

            $job = Serializer::fromLegacy($payload, [$jobClass]);
            if (!$job instanceof JobInterface || $job::class !== $jobClass) {
                return null;
            }

            return $job;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Read the #[QueuedJob] attribute from a job, falling back to defaults.
     */
    private function readAttribute(JobInterface $job): QueuedJob
    {
        $ref = new \ReflectionClass($job);
        $attrs = $ref->getAttributes(QueuedJob::class);

        if ($attrs !== []) {
            return $attrs[0]->newInstance();
        }

        return new QueuedJob();
    }
}
