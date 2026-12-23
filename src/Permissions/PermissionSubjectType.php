<?php

declare(strict_types=1);

namespace Xmf\Permissions;

enum PermissionSubjectType: string
{
    case Group = 'group';
    case User = 'user';
}
