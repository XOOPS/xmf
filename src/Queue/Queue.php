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

use Xmf\Event\EventBus;
use Xmf\Queue\Event\JobDispatched;
use Xmf\Security\Serializer;

/**
 * Queue dispatcher — pushes jobs to the queue table for deferred processing.
 *
 * The queue table (xmf_queue_jobs) stores serialized jobs with status tracking.
 * Jobs are picked up by the QueueRunner, which is triggered via XOOPS cron
 * or a CLI command.
 *
 * Usage:
 *   $queue = $container->get(Queue::class);
 *   $queue->push(new SendWelcomeEmail($user));              // Process ASAP
 *   $queue->later(300, new GenerateThumbnail($image));      // Delay 5 minutes
 *   $queue->pushOn('email', new SendNewsletter($list));     // Specific queue
 *
 * @tier 3 (infrastructure)
 * @source Laravel Queue::push() pattern, database-backed for XOOPS
 * @requires XoopsDatabase (for queue table operations)
 */
class Queue
{
    private const TABLE = 'xmf_queue_jobs';

    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    /**
     * Push a job onto the queue for immediate processing.
     * Uses the queue name from #[QueuedJob] attribute, or 'default'.
     */
    public function push(JobInterface $job): string
    {
        $meta = $this->jobMetadata($job);
        return $this->enqueue($meta['queue'], $job, 0);
    }

    /**
     * Push a job onto a specific named queue (overrides attribute).
     */
    public function pushOn(string $queue, JobInterface $job): string
    {
        return $this->enqueue($queue, $job, 0);
    }

    /**
     * Push a job with a delay (in seconds) before it becomes available.
     * Uses the queue name from #[QueuedJob] attribute, or 'default'.
     */
    public function later(int $delay, JobInterface $job): string
    {
        $meta = $this->jobMetadata($job);
        return $this->enqueue($meta['queue'], $job, $delay);
    }

    /**
     * Get the count of pending jobs, optionally filtered by queue name.
     */
    public function pending(?string $queue = null): int
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT COUNT(*) AS cnt FROM `{$table}` WHERE `status` = 'pending'";
        if ($queue !== null) {
            $sql .= " AND `queue` = " . $this->db->quote($queue);
        }

        $result = $this->db->query($sql);
        if ($result === false) {
            return 0;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if ($row === null) {
            return 0;
        }

        /** @var int|numeric-string $cnt */
        $cnt = $row['cnt'] ?? 0;

        return (int) $cnt;
    }

    /**
     * Purge all completed/failed jobs older than the given age (in seconds).
     */
    public function prune(int $olderThan = 86400): int
    {
        $table = $this->db->prefix(self::TABLE);
        $cutoff = time() - $olderThan;
        $sql = "DELETE FROM `{$table}` WHERE `status` IN ('completed', 'failed')"
             . " AND `created_at` < {$cutoff}";

        $this->db->exec($sql);

        return $this->db->getAffectedRows();
    }

    /**
     * SQL to create the queue table. Used by MigrationRunner or manual setup.
     */
    public static function createTableSql(string $prefix = 'xoops'): string
    {
        $table = $prefix . '_' . self::TABLE;
        return <<<SQL
            CREATE TABLE IF NOT EXISTS `{$table}` (
                `id` INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
                `queue` VARCHAR(64) NOT NULL DEFAULT 'default',
                `job_id` VARCHAR(64) NOT NULL,
                `job_class` VARCHAR(255) NOT NULL,
                `payload` TEXT NOT NULL,
                `status` ENUM('pending','running','completed','failed') NOT NULL DEFAULT 'pending',
                `attempts` INT(11) NOT NULL DEFAULT 0,
                `max_retries` INT(11) NOT NULL DEFAULT 1,
                `available_at` INT(11) NOT NULL DEFAULT 0,
                `reserved_at` INT(11) DEFAULT NULL,
                `completed_at` INT(11) DEFAULT NULL,
                `error_message` TEXT DEFAULT NULL,
                `created_at` INT(11) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
            SQL;
    }

    /**
     * Read the #[QueuedJob] attribute metadata from a job, falling back to defaults.
     *
     * @return array{queue: string, retries: int, backoff: int, timeout: int}
     */
    private function jobMetadata(JobInterface $job): array
    {
        $queue = 'default';
        $retries = 1;
        $backoff = 0;
        $timeout = 60;

        $attrs = (new \ReflectionClass($job))->getAttributes(QueuedJob::class);
        if ($attrs !== []) {
            /** @var QueuedJob $config */
            $config = $attrs[0]->newInstance();
            $queue = $config->queue;
            $retries = $config->retries;
            $backoff = $config->backoff;
            $timeout = $config->timeout;
        }

        return [
            'queue' => $queue,
            'retries' => max(1, $retries),
            'backoff' => max(0, $backoff),
            'timeout' => max(1, $timeout),
        ];
    }

    /**
     * Insert a job row and dispatch the JobDispatched event.
     */
    private function enqueue(string $queue, JobInterface $job, int $delay): string
    {
        $meta = $this->jobMetadata($job);
        $table = $this->db->prefix(self::TABLE);
        $now = time();
        $availableAt = $now + max(0, $delay);
        $jobId = $job->getId();
        $jobClass = $job::class;
        $payload = Serializer::toLegacy($job);

        $sql = "INSERT INTO `{$table}` "
             . "(`queue`, `job_id`, `job_class`, `payload`, `status`, `attempts`, `max_retries`, `available_at`, `created_at`) "
             . "VALUES ("
             . $this->db->quote($queue) . ", "
             . $this->db->quote($jobId) . ", "
             . $this->db->quote($jobClass) . ", "
             . $this->db->quote($payload) . ", "
             . "'pending', 0, {$meta['retries']}, {$availableAt}, {$now})";

        $this->db->exec($sql);

        $this->eventBus?->dispatch(new JobDispatched(
            jobId: $jobId,
            queue: $queue,
            jobClass: $jobClass,
            availableAt: $availableAt,
        ));

        return $jobId;
    }
}
