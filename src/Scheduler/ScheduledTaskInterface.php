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

/**
 * Contract for a scheduled task.
 *
 * Implement this interface and register with TaskRegistry to have
 * the task executed automatically when its cron schedule is due.
 *
 * Usage:
 *   class PruneOldPosts implements ScheduledTaskInterface {
 *       public function getName(): string { return 'prune_old_posts'; }
 *       public function getSchedule(): string { return '0 3 * * *'; } // 3am daily
 *       public function execute(): void { ... }
 *   }
 *
 * @tier 1 (core — zero XOOPS deps)
 */
interface ScheduledTaskInterface
{
    /**
     * Unique task name (used as lock key and for logging).
     */
    public function getName(): string;

    /**
     * Cron expression (5-field: minute hour day month weekday).
     */
    public function getSchedule(): string;

    /**
     * Execute the task.
     *
     * @throws \Throwable on failure — TaskRunner catches and dispatches TaskFailed
     */
    public function execute(): void;
}
