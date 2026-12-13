<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * PHPStan view of the three methods checked by CoreGroupPermissionGateway.
 *
 * @category  Xmf\Permissions
 * @package   Xmf\Permissions
 * @author    XOOPS Development Team
 * @copyright 2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://xoops.org/license)
 * @link      https://xoops.org
 */
interface PermissionHandlerMethods
{
    /**
     * Read the groups granted a permission on one item.
     *
     * @param string $name Permission name.
     * @param int $itemId Item identifier.
     * @param int $moduleId Module identifier.
     * @return mixed An array of group IDs on success, a non-array such as false on failure.
     * @throws \Throwable When the handler signals a read failure by throwing.
     */
    public function getGroupIds(string $name, int $itemId, int $moduleId): mixed;

    /**
     * Remove the item's grants for one permission.
     *
     * @param int $moduleId Module identifier.
     * @param string $name Permission name.
     * @param int $itemId Item identifier.
     * @return mixed The gateway treats a truthy result as success.
     * @throws \Throwable When removal fails with a handler exception.
     */
    public function deleteByModule(int $moduleId, string $name, int $itemId): mixed;

    /**
     * Grant one group a permission on an item.
     *
     * @param string $name Permission name.
     * @param int $itemId Item identifier.
     * @param int $groupId Group identifier.
     * @param int $moduleId Module identifier.
     * @return mixed The gateway treats a truthy result as success.
     * @throws \Throwable When the handler throws while storing the grant.
     */
    public function addRight(string $name, int $itemId, int $groupId, int $moduleId): mixed;
}
