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

namespace Xmf\Audit\Event;

/**
 * Dispatched after an audit entry is successfully written to the database.
 *
 * Excludes old/new values to keep the event lightweight.
 *
 * @tier     infrastructure
 */
final readonly class AuditRecorded
{
    public function __construct(
        public int $actorId,
        public string $entityType,
        public int $entityId,
        public string $action,
        public string $module,
        public int $createdAt,
    ) {
    }
}
