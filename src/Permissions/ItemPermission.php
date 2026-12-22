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

namespace Xmf\Permissions;

/**
 * Group-only, per-item rights of one module (core group_permission).
 *
 * A small convenience for modules that only need "which groups may X item
 * Y". For per-user Grant/Deny, inheritance or bulk list filtering use
 * CapabilityPermissionService; for an admin matrix PermissionMatrixService.
 *
 * @tier     extended
 * @source   SmartObject
 */
class ItemPermission
{
    private ?\XoopsGrouppermHandler $gpermHandler = null;

    private ?int $moduleId = null;

    /**
     * @param string $permName default permission name for deletePermissions()
     */
    public function __construct(private readonly string $moduleDirname, private readonly string $permName = '')
    {
    }

    /**
     * @param int|null $groupId one group, or null for the current user's groups (anonymous when logged out)
     */
    public function accessGranted(string $permName, int $itemId, ?int $groupId = null): bool
    {
        if ($itemId <= 0 || $this->moduleId() < 0) {
            return false; // core checkRight() treats item 0 as "any item"
        }
        $groups = $groupId !== null ? [$groupId] : $this->currentGroups();

        return (bool) $this->handler()->checkRight($permName, $itemId, $groups, $this->moduleId());
    }

    /**
     * Replace the groups that hold $permName on $itemId.
     *
     * @param int[] $groupIds
     */
    public function savePermissions(int $itemId, array $groupIds, string $permName): bool
    {
        $moduleId = $this->moduleId();
        if ($moduleId <= 0 || $itemId < 0 || trim($permName) === '') {
            return false;
        }

        // Puts the previous groups back when a write fails.
        return (new GroupPermissionSynchronizer(new CoreGroupPermissionGateway($this->handler())))
            ->synchronize($moduleId, $permName, $itemId, array_values($groupIds));
    }

    /** Remove the item's rows of the permission name given to the constructor. */
    public function deletePermissions(int $itemId): bool
    {
        if ($this->permName === '' || $this->moduleId() < 0) {
            return false;
        }

        return (bool) $this->handler()->deleteByModule($this->moduleId(), $this->permName, $itemId);
    }

    private function handler(): \XoopsGrouppermHandler
    {
        if ($this->gpermHandler === null) {
            /** @var \XoopsGrouppermHandler $handler */
            $handler = xoops_getHandler('groupperm');
            $this->gpermHandler = $handler;
        }

        return $this->gpermHandler;
    }

    /** The module id, or -1 when no module has that directory name (nothing may be written then). */
    private function moduleId(): int
    {
        if ($this->moduleId === null) {
            /** @var \XoopsModuleHandler|false $handler */
            $handler = xoops_getHandler('module');
            $module = is_object($handler) ? $handler->getByDirname($this->moduleDirname) : null;
            $this->moduleId = is_object($module) ? (int) $module->getVar('mid') : -1;
        }

        return $this->moduleId;
    }

    /** @return list<int> */
    private function currentGroups(): array
    {
        $user = $GLOBALS['xoopsUser'] ?? null;
        if (is_object($user)) {
            return array_values(array_map('intval', $user->getGroups()));
        }

        return [defined('XOOPS_GROUP_ANONYMOUS') ? (int) constant('XOOPS_GROUP_ANONYMOUS') : 3];
    }
}
