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
 * Immutable value object representing a single audit log entry.
 *
 * Corresponds to a row in the xmf_audit_log table.
 *
 * @tier     infrastructure
 */
final readonly class AuditEntry implements \JsonSerializable
{
    public function __construct(
        public int $id,
        public int $actorId,
        public string $actorIp,
        public string $entityType,
        public int $entityId,
        public string $action,
        public string $oldValues,
        public string $newValues,
        public string $module,
        public int $createdAt,
    ) {
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'actorId' => $this->actorId,
            'actorIp' => $this->actorIp,
            'entityType' => $this->entityType,
            'entityId' => $this->entityId,
            'action' => $this->action,
            'oldValues' => $this->oldValues,
            'newValues' => $this->newValues,
            'module' => $this->module,
            'createdAt' => $this->createdAt,
        ];
    }
}
