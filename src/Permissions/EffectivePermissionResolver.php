<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * The one permission decision, as a pure function of preloaded rows.
 *
 * At the item whose rights apply (the source item):
 *   1. a user Deny wins,
 *   2. then a user Grant,
 *   3. then any of the user's groups granted in group_permission,
 *   4. otherwise denied.
 * Module admins are let through by the caller before this runs. There is no
 * group Deny, as in core; group rows in the assignment store are not used.
 */
final class EffectivePermissionResolver
{
    /**
     * @param list<int>                  $groupIds        the user's groups
     * @param array<int, list<int>>      $groupRights     item id => granted group ids, for $capability
     * @param list<PermissionAssignment> $userAssignments the user's rows (any capability or item)
     */
    public static function isAllowed(
        int $userId,
        array $groupIds,
        string $capability,
        int $sourceItemId,
        array $groupRights,
        array $userAssignments,
    ): bool {
        $userDecision = null;
        if ($userId > 0) {
            foreach ($userAssignments as $assignment) {
                if (
                    $assignment->subjectType === PermissionSubjectType::User
                    && $assignment->subjectId === $userId
                    && $assignment->capability === $capability
                    && $assignment->itemId === $sourceItemId
                ) {
                    $userDecision = $assignment->decision;
                    if ($userDecision === PermissionDecision::Deny) {
                        return false;
                    }
                }
            }
        }
        if ($userDecision === PermissionDecision::Grant) {
            return true;
        }

        return array_intersect(array_map('intval', $groupIds), $groupRights[$sourceItemId] ?? []) !== [];
    }
}
