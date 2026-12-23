<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * The single entry point for "may this user do X (on item Y)?".
 *
 * Group rights come from core group_permission, user Grant/Deny from the
 * assignment store, and per-item inheritance from the scope store. Each source
 * is read once per request and cached, so a list page asking about many items
 * costs a fixed number of queries (see allowedItemIds()).
 */
final class CapabilityPermissionService
{
    /** @var array<string, array<int, list<int>>> "moduleId:capability" => item id => group ids */
    private array $groupRights = [];

    /** @var array<string, list<PermissionAssignment>> "moduleId:userId" => rows */
    private array $userRows = [];

    public function __construct(
        private readonly GroupPermissionGateway $groups,
        private readonly CapabilityAssignmentStore $assignments,
        private readonly PermissionScopeStore $scopes,
        private readonly int $anonymousGroupId = 3,
    ) {
    }

    public static function fromXoops(): self
    {
        return new self(
            CoreGroupPermissionGateway::fromXoops(),
            CapabilityAssignmentStore::fromXoops(),
            PermissionScopeStore::fromXoops(),
            defined('XOOPS_GROUP_ANONYMOUS') ? (int) constant('XOOPS_GROUP_ANONYMOUS') : 3,
        );
    }

    /**
     * @param int                  $itemId PermissionScope::MODULE_ITEM_ID for a module-level capability
     * @param PermissionScope|null $scope  set for per-item rights with inheritance; null = rights of $itemId exactly
     */
    public function isAllowed(
        int $moduleId,
        string $capability,
        ?\XoopsUser $user = null,
        int $itemId = PermissionScope::MODULE_ITEM_ID,
        ?PermissionScope $scope = null,
    ): bool {
        return $this->allowedItemIds($moduleId, $capability, $user, [$itemId], $scope) !== [];
    }

    /**
     * The subset of $itemIds the user may use $capability on, in input order.
     *
     * @param list<int> $itemIds
     * @return list<int>
     */
    public function allowedItemIds(
        int $moduleId,
        string $capability,
        ?\XoopsUser $user,
        array $itemIds,
        ?PermissionScope $scope = null,
    ): array {
        if ($moduleId <= 0 || $capability === '' || $itemIds === []) {
            return [];
        }
        $itemIds = array_values(array_map('intval', $itemIds));
        if ($user instanceof \XoopsUser && $user->isAdmin($moduleId)) {
            return $itemIds;
        }

        $userId = $user instanceof \XoopsUser ? (int) $user->getVar('uid') : 0;
        $groupIds = $user instanceof \XoopsUser
            ? array_values(array_map('intval', $user->getGroups()))
            : [$this->anonymousGroupId];
        try {
            $groupRights = $this->groupRights($moduleId, $capability);
            $userRows = $this->userRows($moduleId, $userId);

            return array_values(array_filter(
                $itemIds,
                fn(int $itemId): bool => EffectivePermissionResolver::isAllowed(
                    $userId,
                    $groupIds,
                    $capability,
                    $scope === null ? $itemId : $this->scopes->sourceItemId($moduleId, $scope, $itemId),
                    $groupRights,
                    $userRows,
                ),
            ));
        } catch (PermissionReadException) {
            return []; // rights that cannot be read are not granted
        }
    }

    /** Drop cached rows, e.g. after saving a matrix in the same request. */
    public function forget(): void
    {
        $this->groupRights = [];
        $this->userRows = [];
        $this->scopes->forget();
    }

    /** @return array<int, list<int>> */
    private function groupRights(int $moduleId, string $capability): array
    {
        return $this->groupRights[$moduleId . ':' . $capability]
            ??= $this->groups->rightsByItem($capability, $moduleId);
    }

    /** @return list<PermissionAssignment> */
    private function userRows(int $moduleId, int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        return $this->userRows[$moduleId . ':' . $userId]
            ??= $this->assignments->assignmentsForSubject($moduleId, PermissionSubjectType::User, $userId);
    }
}
