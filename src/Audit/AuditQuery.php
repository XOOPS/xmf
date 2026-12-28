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

namespace Xmf\Audit;

/**
 * Simple query filter object for AuditLogger::query().
 *
 * All filter properties are nullable — only non-null filters are applied.
 * Filters are combined with AND logic.
 *
 * @tier     infrastructure
 */
final readonly class AuditQuery
{
    public function __construct(
        public ?int $actorId = null,
        public ?string $entityType = null,
        public ?int $entityId = null,
        public ?string $action = null,
        public ?string $module = null,
        public ?int $since = null,
        public ?int $until = null,
        public int $limit = 100,
    ) {
    }
}
