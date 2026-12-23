<?php

declare(strict_types=1);

namespace Xmf\Permissions;

enum PermissionDecision: string
{
    case Grant = 'grant';
    case Deny = 'deny';
}
