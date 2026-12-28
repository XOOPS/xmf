<?php

declare(strict_types=1);

namespace Xmf\Auth;

use Xmf\Permissions\CapabilityPermissionService;
use Xmf\Permissions\PermissionScope;

/**
 * XOOPS Module Permission Checker
 *
 * Current-user, one-module view of Xmf\Permissions\CapabilityPermissionService
 * (the single permission decision point). Covers both module-level and
 * item-level permission checks.
 *
 * Register once in the module composition root and inject into services,
 * policies, and middleware.
 *
 * Usage:
 *   $perms = new ModulePermissions('mymodule', $currentUserProvider);
 *
 *   if ($perms->canEdit('article', $articleId)) { ... }
 *   if ($perms->isModuleAdmin()) { ... }
 *
 *   $allowed = $perms->getPermittedItems('article_view');
 *
 * @tier extended
 */
final class ModulePermissions
{
    private readonly object $permHandler;

    private ?CapabilityPermissionService $service;

    public function __construct(
        private readonly string $moduleDirname,
        private readonly CurrentUserProvider $user,
        ?CapabilityPermissionService $service = null,
    ) {
        $this->permHandler = xoops_getHandler('groupperm');
        $this->service = $service;
    }

    // =========================================================================
    // Permission Checks
    // =========================================================================

    /**
     * Check whether the current user holds a named permission.
     *
     * When $itemId is provided the check is item-level (e.g. "can this user
     * edit article #42?"). Without $itemId the check is module-level
     * (PermissionScope::MODULE_ITEM_ID). Goes through
     * CapabilityPermissionService, so per-user Grant/Deny rows apply too.
     */
    public function hasPermission(string $permissionName, ?int $itemId = null, ?PermissionScope $scope = null): bool
    {
        $this->service ??= CapabilityPermissionService::fromXoops();
        $user = $this->user->getUser();

        return $this->service->isAllowed(
            $this->moduleId(),
            $permissionName,
            $user instanceof \XoopsUser ? $user : null,
            $itemId ?? PermissionScope::MODULE_ITEM_ID,
            $scope,
        );
    }

    /**
     * Combine item type and action into a permission name and check.
     *
     * Convention: "{itemType}_{action}", e.g. "article_edit".
     */
    public function can(string $action, string $itemType, int $itemId): bool
    {
        return $this->hasPermission("{$itemType}_{$action}", $itemId);
    }

    // =========================================================================
    // Shorthand Checks
    // =========================================================================

    public function canView(string $itemType, int $itemId): bool
    {
        return $this->can('view', $itemType, $itemId);
    }

    public function canEdit(string $itemType, int $itemId): bool
    {
        return $this->can('edit', $itemType, $itemId);
    }

    public function canDelete(string $itemType, int $itemId): bool
    {
        return $this->can('delete', $itemType, $itemId);
    }

    public function canCreate(string $itemType): bool
    {
        return $this->hasPermission("{$itemType}_create");
    }

    // =========================================================================
    // Role / Admin Checks
    // =========================================================================

    /**
     * Whether the current user is an admin of this module.
     */
    public function isModuleAdmin(): bool
    {
        return $this->user->isAdmin($this->moduleId());
    }

    /**
     * Whether the current user is a site (super) admin.
     */
    public function isSiteAdmin(): bool
    {
        return $this->user->isAdmin(1);
    }

    // =========================================================================
    // Bulk Queries
    // =========================================================================

    /**
     * Return all item IDs the current user's groups hold the permission for.
     *
     * Group rows only; to filter a list with per-user rows and inheritance
     * applied, use CapabilityPermissionService::allowedItemIds().
     *
     * @return list<int>
     */
    public function getPermittedItems(string $permissionName): array
    {
        return (array) $this->permHandler->getItemIds(
            $permissionName,
            $this->user->getGroups(),
            $this->moduleId()
        );
    }

    // =========================================================================
    // Private Helpers
    // =========================================================================

    /** @var int|null Cached module ID */
    private ?int $cachedModuleId = null;

    private function moduleId(): int
    {
        if ($this->cachedModuleId === null) {
            $handler              = xoops_getHandler('module');
            $module               = $handler->getByDirname($this->moduleDirname);
            $this->cachedModuleId = $module ? (int) $module->getVar('mid') : 0;
        }

        return $this->cachedModuleId;
    }
}
