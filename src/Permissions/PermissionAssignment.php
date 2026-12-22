<?php

declare(strict_types=1);

namespace Xmf\Permissions;

final readonly class PermissionAssignment
{
    public function __construct(
        public PermissionSubjectType $subjectType,
        public int $subjectId,
        public string $capability,
        public PermissionDecision $decision = PermissionDecision::Grant,
        public int $itemId = PermissionScope::MODULE_ITEM_ID,
    ) {
    }
}
