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
 * Result of a single task execution.
 *
 * @tier 1 (core — pure data)
 */
final readonly class TaskRunResult
{
    public function __construct(
        /** Task name */
        public string $taskName,
        /** Whether the task succeeded */
        public bool $success,
        /** Human-readable message */
        public string $message = '',
    ) {
    }
}
