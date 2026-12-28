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
 * Readonly DTO describing a registered scheduled task.
 *
 * Used by TaskRegistry to track task metadata and by TaskRunner
 * to decide whether to execute.
 *
 * @tier 1 (core — zero XOOPS deps)
 */
final readonly class TaskDefinition
{
    public function __construct(
        /** Unique task name */
        public string $name,
        /** Cron expression (5-field) */
        public string $schedule,
        /** Human-readable description */
        public string $description = '',
        /** Whether the task is enabled */
        public bool $enabled = true,
    ) {
    }
}
