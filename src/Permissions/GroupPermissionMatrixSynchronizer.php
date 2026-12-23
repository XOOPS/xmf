<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * Saves a submitted group x capability matrix for one item.
 *
 * Each capability goes through GroupPermissionSynchronizer, which skips
 * unchanged rows and restores the previous groups when a write fails.
 */
final readonly class GroupPermissionMatrixSynchronizer
{
    public function __construct(private GroupPermissionGateway $gateway)
    {
    }

    /**
     * @param list<string> $capabilityNames
     * @param list<int> $allowedGroupIds
     * @param array<string, list<int>|array<int|string, mixed>> $submittedPermissions capability => [groupId => value]
     * @param list<int> $requiredGroupIds always granted (e.g. webmasters)
     */
    public function synchronize(
        int $moduleId,
        array $capabilityNames,
        array $allowedGroupIds,
        array $submittedPermissions,
        array $requiredGroupIds = [],
        int $itemId = PermissionScope::MODULE_ITEM_ID,
    ): bool {
        if ($moduleId <= 0) {
            return false;
        }

        $allowedGroups = array_fill_keys(array_map('intval', $allowedGroupIds), true);
        $synchronizer = new GroupPermissionSynchronizer($this->gateway);
        foreach ($capabilityNames as $capability) {
            $groupIds = array_map('intval', $requiredGroupIds);
            $groupValues = $submittedPermissions[$capability] ?? [];
            foreach (is_array($groupValues) ? $groupValues : [] as $groupKey => $value) {
                $groupId = (int) $groupKey;
                if (isset($allowedGroups[$groupId]) && self::isTicked($value)) {
                    $groupIds[] = $groupId;
                }
            }

            if (!$synchronizer->synchronize($moduleId, $capability, $itemId, $groupIds)) {
                return false;
            }
        }

        return true;
    }

    /** A ticked box posts a non-empty value; "0" and nested values are no tick. */
    private static function isTicked(mixed $value): bool
    {
        return is_scalar($value) && !in_array((string) $value, ['', '0'], true);
    }
}
