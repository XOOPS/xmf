<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/** PHPStan view of the three methods checked by CoreGroupPermissionGateway. */
interface PermissionHandlerMethods
{
    /** A failed read may return a non-array value. */
    public function getGroupIds(string $name, int $itemId, int $moduleId): mixed;

    public function deleteByModule(int $moduleId, string $name, int $itemId): mixed;

    public function addRight(string $name, int $itemId, int $groupId, int $moduleId): mixed;
}
