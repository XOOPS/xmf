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
 * Idempotently replaces one module/item permission assignment.
 *
 * @category  Xmf\Permissions\GroupPermissionSynchronizer
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class GroupPermissionSynchronizer
{
    /** The grants already were the requested ones; nothing was written. */
    public const UNCHANGED = 'unchanged';

    /** The requested grants are in place. */
    public const REPLACED = 'replaced';

    /** The current grants could not be read; nothing was written. */
    public const READ_FAILED = 'readFailed';

    /** Another request kept the item locked past the timeout; nothing was written. */
    public const LOCK_TIMEOUT = 'lockTimeout';

    /** The current grants could not be removed; nothing changed. */
    public const NOT_REMOVED = 'notRemoved';

    /** A write failed; the item has its previous grants again, or a fresh read found them still in place. */
    public const RESTORED = 'restored';

    /** A write failed, and the previous grants could not be confirmed in place or put back: check the item. */
    public const RESTORE_FAILED = 'restoreFailed';

    /**
     * @param GroupPermissionGateway $gateway the store; CoreGroupPermissionGateway also locks each item
     */
    public function __construct(private GroupPermissionGateway $gateway)
    {
    }

    /**
     * Replace the grants of one item, as synchronizeWithOutcome() does.
     *
     * @param int              $moduleId       the module, 1 or more
     * @param string           $permissionName the permission name, not blank
     * @param int              $itemId         the item, 0 or more
     * @param list<int|string> $groupIds       the groups to grant; an entry that is not numeric, or
     *                                         whose int value is below 1, is dropped
     *
     * @return bool true when the requested grants are in place (UNCHANGED or REPLACED)
     *
     * @throws \InvalidArgumentException for a module id below 1, a negative item id or a blank permission name
     */
    public function synchronize(int $moduleId, string $permissionName, int $itemId, array $groupIds): bool
    {
        return \in_array(
            $this->synchronizeWithOutcome($moduleId, $permissionName, $itemId, $groupIds),
            [self::UNCHANGED, self::REPLACED],
            true,
        );
    }

    /**
     * synchronize() that says what happened: one of the class constants, so a caller can
     * tell "nothing changed" (READ_FAILED, LOCK_TIMEOUT, NOT_REMOVED, RESTORED) from "check
     * the item" (RESTORE_FAILED).
     *
     * Core MySQL connections lock the rows in a transaction and delete only obsolete
     * groups. Other gateways read, add missing grants, delete and re-add the desired set. A
     * failed write puts the original grants back. When adding the missing grants or the delete
     * fails, the grants are read again first: if they still are the original ones nothing is
     * deleted, and if that read fails nothing is deleted either (RESTORE_FAILED). With the core gateway
     * (CoreGroupPermissionGateway::withItemLock()) the whole sequence holds the item's lock, so concurrent saves of one item cannot interleave. A
     * gateway call that throws (a mysqli_sql_exception in strict report mode) counts as that
     * call failing, and is handled like a false return. Putting the grants back is best effort:
     * after RESTORE_FAILED the item may lack grants or hold extra ones.
     *
     * @param int              $moduleId       the module, 1 or more
     * @param string           $permissionName the permission name, not blank; trimmed with PHP's trim()
     *                                         (spaces, tabs, line breaks, vertical tabs, NUL bytes)
     *                                         before the first read
     * @param int              $itemId         the item, 0 or more
     * @param list<int|string> $groupIds       the groups to grant, as for synchronize()
     *
     * @return string one of UNCHANGED, REPLACED, READ_FAILED, LOCK_TIMEOUT, NOT_REMOVED, RESTORED
     *                or RESTORE_FAILED
     *
     * @throws \InvalidArgumentException for a module id below 1, a negative item id or a blank permission name
     */
    public function synchronizeWithOutcome(int $moduleId, string $permissionName, int $itemId, array $groupIds): string
    {
        if ($moduleId <= 0 || $itemId < 0 || '' === trim($permissionName)) {
            throw new \InvalidArgumentException('Module id, permission name, and item id must identify a permission explicitly.');
        }
        // One name for every read and write: XOOPS 2.5's Criteria trims it, in core's delete only.
        $permissionName = trim($permissionName);

        $desired = self::normaliseIds($groupIds);
        $replace = fn (): string => $this->replace($moduleId, $permissionName, $itemId, $desired);

        if (!$this->gateway instanceof CoreGroupPermissionGateway) {
            return $replace();
        }

        $gateway = $this->gateway;
        $run = $gateway->withItemLock(
            $moduleId,
            $itemId,
            fn (): string => $gateway->replaceOnConnection($permissionName, $itemId, $moduleId, $desired) ?? $replace(),
        );

        return $run['locked'] && is_string($run['result']) ? $run['result'] : self::LOCK_TIMEOUT;
    }

    /** @param list<int> $desired */
    private function replace(int $moduleId, string $permissionName, int $itemId, array $desired): string
    {
        try {
            $original = self::normaliseIds($this->gateway->groupIds($permissionName, $itemId, $moduleId));
        } catch (\Throwable) {
            // "No groups" would delete grants that were never read; write nothing instead.
            return self::READ_FAILED;
        }

        if ($desired === $original) {
            return self::UNCHANGED;
        }

        // Add before deleting: the new grants go in next to the old ones first, so a failing
        // add is found before anything was removed.
        if (!$this->addAll($moduleId, $permissionName, $itemId, array_values(array_diff($desired, $original)))) {
            return $this->recover($moduleId, $permissionName, $itemId, $original, self::RESTORED);
        }

        if (!$this->attempt(fn (): bool => $this->gateway->deleteItem($permissionName, $itemId, $moduleId))) {
            return $this->recover($moduleId, $permissionName, $itemId, $original, self::NOT_REMOVED);
        }

        if ($this->addAll($moduleId, $permissionName, $itemId, $desired)) {
            return self::REPLACED;
        }

        return $this->restore($moduleId, $permissionName, $itemId, $original) ? self::RESTORED : self::RESTORE_FAILED;
    }

    /**
     * After a failed add of the missing grants or a failed delete: a write that failed, or threw,
     * may have changed rows anyway, so a fresh read decides. When it shows the original grants,
     * nothing is deleted and $unchanged is returned; when the read fails, nothing is deleted
     * either (a delete now could remove grants that are still there); otherwise the original
     * grants are put back.
     *
     * @param list<int> $original
     * @param string    $unchanged the outcome when the grants still are the original ones
     *
     * @return string $unchanged, RESTORED or RESTORE_FAILED
     */
    private function recover(int $moduleId, string $permissionName, int $itemId, array $original, string $unchanged): string
    {
        try {
            $now = self::normaliseIds($this->gateway->groupIds($permissionName, $itemId, $moduleId));
        } catch (\Throwable) {
            return self::RESTORE_FAILED;
        }
        if ($now === $original) {
            return $unchanged;
        }

        return $this->restore($moduleId, $permissionName, $itemId, $original) ? self::RESTORED : self::RESTORE_FAILED;
    }

    /**
     * @param list<int> $groupIds
     *
     * @return bool whether every previous grant is back
     */
    private function restore(int $moduleId, string $permissionName, int $itemId, array $groupIds): bool
    {
        // No transaction across the gateway (group_permission is MyISAM on most sites):
        // the restore is best effort, and a failed one is reported
        return $this->attempt(fn (): bool => $this->gateway->deleteItem($permissionName, $itemId, $moduleId))
            && $this->addAll($moduleId, $permissionName, $itemId, $groupIds);
    }

    /** @param list<int> $groupIds */
    private function addAll(int $moduleId, string $permissionName, int $itemId, array $groupIds): bool
    {
        foreach ($groupIds as $groupId) {
            if (!$this->attempt(fn (): bool => $this->gateway->add($permissionName, $itemId, $groupId, $moduleId))) {
                return false;
            }
        }

        return true;
    }

    /**
     * A gateway write: its result, or false when it throws.
     *
     * @param callable(): bool $write
     */
    private function attempt(callable $write): bool
    {
        try {
            return $write();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param array<mixed> $ids
     * @return list<int>
     */
    private static function normaliseIds(array $ids): array
    {
        $normalised = array_values(array_unique(array_filter(array_map(static fn(mixed $id): int => is_numeric($id) ? (int) $id : 0, $ids), static fn(int $id): bool => $id > 0)));
        sort($normalised, SORT_NUMERIC);

        return $normalised;
    }
}
