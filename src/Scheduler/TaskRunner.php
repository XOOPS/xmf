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

namespace Xmf\Scheduler;

use Xmf\Event\EventBus;
use Xmf\Scheduler\Event\TaskCompleted;
use Xmf\Scheduler\Event\TaskFailed;
use Xmf\Scheduler\Event\TaskStarted;

/**
 * Executes due scheduled tasks with event dispatching and overlap prevention.
 *
 * Uses file-based locking (flock) to prevent concurrent execution of the
 * same task when cron fires overlapping invocations.
 *
 * Usage:
 *   $runner = new TaskRunner($registry, $eventBus, '/tmp/scheduler-locks');
 *   $results = $runner->runDueTasks(new \DateTimeImmutable());
 *
 * @tier 3 (infrastructure — uses file I/O for locking)
 */
final class TaskRunner
{
    public function __construct(
        private readonly TaskRegistry $registry,
        private readonly ?EventBus $eventBus = null,
        private readonly ?string $lockDir = null,
    ) {
    }

    /**
     * Run all tasks that are due at the given time.
     *
     * @return list<TaskRunResult>
     */
    public function runDueTasks(\DateTimeImmutable $now): array
    {
        $dueTasks = $this->registry->getDueTasks($now);
        $results = [];

        foreach ($dueTasks as $task) {
            $results[] = $this->runTask($task, $now);
        }

        return $results;
    }

    /**
     * Run a single task with locking and event dispatching.
     */
    public function runTask(ScheduledTaskInterface $task, ?\DateTimeImmutable $now = null): TaskRunResult
    {
        $now ??= new \DateTimeImmutable();
        $name = $task->getName();

        // Acquire lock (skip if already running)
        $lock = $this->acquireLock($name);
        if ($lock === null) {
            return new TaskRunResult($name, false, 'Task is already running (locked).');
        }

        try {
            $this->dispatch(new TaskStarted(
                taskName: $name,
                schedule: $task->getSchedule(),
                startedAt: $now,
            ));

            $startTime = hrtime(true);
            $task->execute();
            $duration = (hrtime(true) - $startTime) / 1e9;

            $this->dispatch(new TaskCompleted(
                taskName: $name,
                duration: $duration,
                completedAt: new \DateTimeImmutable(),
            ));

            return new TaskRunResult($name, true, 'Completed in ' . round($duration, 3) . 's.');
        } catch (\Throwable $e) {
            $duration = (hrtime(true) - ($startTime ?? hrtime(true))) / 1e9;

            $this->dispatch(new TaskFailed(
                taskName: $name,
                exception: $e,
                duration: $duration,
                failedAt: new \DateTimeImmutable(),
            ));

            return new TaskRunResult($name, false, $e->getMessage());
        } finally {
            $this->releaseLock($lock, $name);
        }
    }

    /**
     * Acquire a file lock for the given task.
     *
     * @return resource|null Lock file handle, or null if already locked
     */
    private function acquireLock(string $taskName): mixed
    {
        if ($this->lockDir === null) {
            // No lock directory — skip locking (useful for testing)
            $handle = fopen('php://memory', 'r');
            return $handle !== false ? $handle : null;
        }

        if (!is_dir($this->lockDir)) {
            @mkdir($this->lockDir, 0755, true);
        }

        $lockFile = $this->lockDir . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $taskName) . '.lock';
        $handle = @fopen($lockFile, 'c');
        if ($handle === false) {
            return null;
        }

        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return null;
        }

        return $handle;
    }

    /**
     * Release a file lock.
     *
     * @param resource $handle
     */
    private function releaseLock(mixed $handle, string $taskName): void
    {
        if (!is_resource($handle)) {
            return;
        }

        flock($handle, LOCK_UN);
        fclose($handle);

        if ($this->lockDir !== null) {
            $lockFile = $this->lockDir . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $taskName) . '.lock';
            @unlink($lockFile);
        }
    }

    /**
     * Dispatch an event if EventBus is available.
     */
    private function dispatch(object $event): void
    {
        $this->eventBus?->dispatch($event);
    }
}
