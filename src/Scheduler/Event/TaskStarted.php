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

namespace Xmf\Scheduler\Event;

/**
 * Dispatched when a scheduled task begins execution.
 *
 * @tier 1 (core)
 */
final readonly class TaskStarted
{
    public function __construct(
        /** Unique task name */
        public string $taskName,
        /** Cron schedule expression */
        public string $schedule,
        /** When execution started */
        public \DateTimeImmutable $startedAt,
    ) {
    }
}
