<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * Minimal persistence port over core group_permission.
 *
 * @category  Xmf\Permissions\GroupPermissionGateway
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
interface GroupPermissionGateway
{
    /**
     * The groups granted one permission on one item.
     *
     * @param string $permissionName the permission name (gperm_name)
     * @param int    $itemId         the item (gperm_itemid)
     * @param int    $moduleId       the module (gperm_modid)
     *
     * @return list<int> the granted groups; [] means none are granted
     *
     * @throws PermissionReadException when the store could not be read (never [] for that)
     */
    public function groupIds(string $permissionName, int $itemId, int $moduleId): array;

    /**
     * Every row of one permission name in one module, in one read.
     *
     * @param string $permissionName the permission name (gperm_name)
     * @param int    $moduleId       the module (gperm_modid)
     *
     * @return array<int, list<int>> item id => group ids; [] means no item has a grant
     *
     * @throws PermissionReadException when the store could not be read (never [] for that)
     */
    public function rightsByItem(string $permissionName, int $moduleId): array;

    /**
     * Remove every grant of one permission name on one item.
     *
     * @param string $permissionName the permission name (gperm_name)
     * @param int    $itemId         the item (gperm_itemid)
     * @param int    $moduleId       the module (gperm_modid)
     *
     * @return bool false when the grants could not be removed; a call may also throw, which
     *              GroupPermissionSynchronizer handles like false
     *
     * @throws \Throwable when the store fails in a way the implementation does not turn into false
     */
    public function deleteItem(string $permissionName, int $itemId, int $moduleId): bool;

    /**
     * Grant one permission on one item to one group.
     *
     * @param string $permissionName the permission name (gperm_name)
     * @param int    $itemId         the item (gperm_itemid)
     * @param int    $groupId        the group (gperm_groupid)
     * @param int    $moduleId       the module (gperm_modid)
     *
     * @return bool false when the grant could not be saved; a call may also throw, which
     *              GroupPermissionSynchronizer handles like false
     *
     * @throws \Throwable when the store fails in a way the implementation does not turn into false
     */
    public function add(string $permissionName, int $itemId, int $groupId, int $moduleId): bool;
}
