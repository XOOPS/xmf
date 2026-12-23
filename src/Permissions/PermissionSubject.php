<?php

declare(strict_types=1);

namespace Xmf\Permissions;

final readonly class PermissionSubject
{
    public function __construct(
        public PermissionSubjectType $type,
        public int $id,
        public string $label,
        public bool $locked = false,
    ) {
    }
}
