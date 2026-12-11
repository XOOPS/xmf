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
 * Adapter for XOOPS' legacy XoopsGroupPermHandler.
 *
 * Every read and write trims the permission name with PHP's trim() (spaces, tabs, line
 * breaks, vertical tabs and NUL bytes), so " view" and "view" are one name everywhere
 * (XOOPS 2.5's Criteria trims it the same way in core's own queries).
 *
 * @category  Xmf\Permissions\CoreGroupPermissionGateway
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class CoreGroupPermissionGateway implements GroupPermissionGateway
{
    /** Seconds withItemLock() waits for another writer of the same item. */
    private const LOCK_TIMEOUT = 10;

    /**
     * @param \XoopsGroupPermHandler $handler core's handler, or an object with the same methods
     *
     * @throws \InvalidArgumentException when the handler lacks a method the item replacement
     *                                   calls (getObjects() is needed only by rightsByItem())
     */
    public function __construct(private object $handler)
    {
        foreach (['getGroupIds', 'deleteByModule', 'addRight'] as $method) {
            if (!method_exists($handler, $method)) {
                throw new \InvalidArgumentException(sprintf('Permission handler lacks required method %s().', $method));
            }
        }
    }

    /**
     * The gateway over core's group-permission handler.
     *
     * @return self
     *
     * @throws \RuntimeException when XOOPS is not loaded, or core has no group-permission handler
     */
    public static function fromXoops(): self
    {
        if (!function_exists('xoops_getHandler')) {
            throw new \RuntimeException('XOOPS is not loaded: xoops_getHandler() is undefined.');
        }
        $handler = xoops_getHandler('groupperm');
        if (!$handler instanceof \XoopsGroupPermHandler) {
            throw new \RuntimeException('XOOPS group-permission handler is unavailable.');
        }

        return new self($handler);
    }

    /**
     * The groups granted on one item, read through the handler's own connection so that a
     * failed query is a PermissionReadException instead of the empty list the core handler
     * returns for it. A handler without a database connection is read through getGroupIds(),
     * which must throw, or return no list (false, say), for a failed read: an empty list is
     * taken as "no grants".
     *
     * @param string $permissionName the permission name (gperm_name)
     * @param int    $itemId         the item (gperm_itemid)
     * @param int    $moduleId       the module (gperm_modid)
     *
     * @return list<int> the granted groups; [] means none are granted
     *
     * @throws PermissionReadException when the query failed, or the handler threw
     */
    public function groupIds(string $permissionName, int $itemId, int $moduleId): array
    {
        $permissionName = trim($permissionName);
        if (null === $this->db()) {
            try {
                $ids = $this->handler->getGroupIds($permissionName, $itemId, $moduleId);
                if (!is_array($ids)) {
                    throw new \UnexpectedValueException('getGroupIds() returned no list.');
                }
            } catch (\Throwable $e) {
                throw new PermissionReadException(sprintf('Could not read the "%s" grants of item %d.', $permissionName, $itemId), 0, $e);
            }

            return self::normaliseIds($ids);
        }

        return $this->readRights($permissionName, $moduleId, $itemId)[$itemId] ?? [];
    }

    /**
     * Every row of one permission name in one module, read with the same checked query as
     * groupIds() (core getObjects() returns [] for a failed query too). A handler without a
     * database connection is read through getObjects(), which must throw, or return no list
     * (false, say), for a failed read: an empty list is taken as "no grants".
     *
     * @param string $permissionName the permission name (gperm_name)
     * @param int    $moduleId       the module (gperm_modid)
     *
     * @return array<int, list<int>> item id => group ids; [] means no item has a grant
     *
     * @throws PermissionReadException when the query failed, the handler threw, or it can read
     *                                 neither way
     */
    public function rightsByItem(string $permissionName, int $moduleId): array
    {
        $permissionName = trim($permissionName);
        if (null !== $this->db()) {
            return $this->readRights($permissionName, $moduleId, null);
        }
        // @phpstan-ignore function.alreadyNarrowedType (a duck-typed handler need not have it)
        if (!method_exists($this->handler, 'getObjects')) {
            throw new PermissionReadException('The permission handler has neither a database connection nor getObjects().');
        }

        $rights = [];
        try {
            // Inside the try: without XOOPS core, the Criteria classes are missing too.
            $criteria = new \CriteriaCompo(new \Criteria('gperm_name', $permissionName));
            $criteria->add(new \Criteria('gperm_modid', $moduleId));
            $objects = $this->handler->getObjects($criteria);
            if (!is_iterable($objects)) {
                throw new \UnexpectedValueException('getObjects() returned no list.');
            }
            foreach ($objects as $right) {
                if ($right instanceof \XoopsObject) {
                    $rights[self::id($right->getVar('gperm_itemid'))][] = self::id($right->getVar('gperm_groupid'));
                }
            }
        } catch (\Throwable $e) {
            throw new PermissionReadException(sprintf('Could not read the "%s" grants of module %d.', $permissionName, $moduleId), 0, $e);
        }

        return array_map(self::normaliseIds(...), $rights);
    }

    /**
     * A named database lock (GET_LOCK) per module and item, so it also covers an item that has
     * no rows yet and works on MyISAM tables. The lock is taken on the handler's connection
     * ($handler->db); a handler without one is locked through core's connection. Fail closed: when no lock is granted, $operation does not
     * run. The lock is released on the way out, also when $operation throws.
     *
     * Advisory: it serializes writers that take it (the synchronizer, and through it
     * ModuleTools). Core's own permission forms do not take it.
     *
     * @template T
     *
     * @param int           $moduleId  the module (gperm_modid)
     * @param int           $itemId    the item (gperm_itemid)
     * @param callable(): T $operation run while the lock is held
     *
     * @return array{locked: bool, result: T|null} locked false: the lock was not granted in
     *                                             time and $operation did not run
     */
    public function withItemLock(int $moduleId, int $itemId, callable $operation): array
    {
        try {
            // The handler's own connection (also one injected by a caller), else core's.
            $db = get_object_vars($this->handler)['db'] ?? null;
            $db = is_object($db) ? $db : \XoopsDatabaseFactory::getDatabaseConnection();
            if (!method_exists($db, 'prefix') || !method_exists($db, 'quote')) {
                return ['locked' => false, 'result' => null];
            }
            $table = $db->prefix('group_permission');
            $name = is_string($table) ? $db->quote(hash('sha256', $table . ':' . $moduleId . ':' . $itemId)) : null;
            if (!is_string($name)) {
                return ['locked' => false, 'result' => null];
            }
            $acquired = 1 === self::scalar($db, sprintf('SELECT GET_LOCK(%s, %d)', $name, self::LOCK_TIMEOUT));
        } catch (\Throwable) {
            $acquired = false; // no connection, or an error in strict report mode: nothing ran
        }
        if (!$acquired) {
            return ['locked' => false, 'result' => null];
        }

        try {
            return ['locked' => true, 'result' => $operation()];
        } finally {
            try {
                self::scalar($db, sprintf('SELECT RELEASE_LOCK(%s)', $name));
            } catch (\Throwable) {
                // The server drops a named lock with its session; keep $operation's outcome.
            }
        }
    }

    /**
     * Remove every grant of one permission name on one item, through deleteByModule().
     *
     * @param string $permissionName the permission name (gperm_name)
     * @param int    $itemId         the item (gperm_itemid)
     * @param int    $moduleId       the module (gperm_modid)
     *
     * @return bool false when the handler did not remove them; what the handler throws passes
     */
    public function deleteItem(string $permissionName, int $itemId, int $moduleId): bool
    {
        return (bool) $this->handler->deleteByModule($moduleId, trim($permissionName), $itemId);
    }

    /**
     * Grant one permission on one item to one group, through addRight().
     *
     * @param string $permissionName the permission name (gperm_name)
     * @param int    $itemId         the item (gperm_itemid)
     * @param int    $groupId        the group (gperm_groupid)
     * @param int    $moduleId       the module (gperm_modid)
     *
     * @return bool false when the handler did not save it; what the handler throws passes
     */
    public function add(string $permissionName, int $itemId, int $groupId, int $moduleId): bool
    {
        return (bool) $this->handler->addRight(trim($permissionName), $itemId, $groupId, $moduleId);
    }

    /**
     * The handler's connection when it is core's MySQL connection (the checked reads need
     * fetchArray() and isResultSet()), else null.
     */
    private function db(): ?\XoopsMySQLDatabase
    {
        // An object with the handler's methods need not have its public $db.
        $db = get_object_vars($this->handler)['db'] ?? null;

        return $db instanceof \XoopsMySQLDatabase ? $db : null;
    }

    /**
     * @return array<int, list<int>> item id => group ids
     *
     * @throws PermissionReadException when the query failed
     */
    private function readRights(string $permissionName, int $moduleId, ?int $itemId): array
    {
        $db = $this->db();
        if (null === $db) {
            throw new PermissionReadException('The permission handler has no database connection.');
        }
        $sql = sprintf(
            'SELECT gperm_itemid, gperm_groupid FROM %s WHERE gperm_name = %s AND gperm_modid = %d',
            $db->prefix('group_permission'),
            $db->quote($permissionName),
            $moduleId,
        );
        if (null !== $itemId) {
            $sql .= sprintf(' AND gperm_itemid = %d', $itemId);
        }
        $failure = null;
        try {
            $result = $db->query($sql);
            if ($db->isResultSet($result)) {
                $rights = [];
                try {
                    while (is_array($row = $db->fetchArray($result))) {
                        $rights[self::id($row['gperm_itemid'] ?? $itemId)][] = self::id($row['gperm_groupid'] ?? 0);
                    }
                    // Core returns false for both EOF and a failed fetch.
                    if ($db->errno() === 0) {
                        return array_map(self::normaliseIds(...), $rights);
                    }
                } finally {
                    $db->freeRecordSet($result);
                }
            }
        } catch (\Throwable $e) {
            $failure = $e;
        }

        throw new PermissionReadException(null === $itemId
            ? sprintf('Could not read the "%s" grants of module %d.', $permissionName, $moduleId)
            : sprintf('Could not read the "%s" grants of item %d.', $permissionName, $itemId), 0, $failure);
    }

    /**
     * The first column of a one-row query as an int, or null when it could not be read. The
     * connection is core's or one with the same query(), fetchArray() and freeRecordSet().
     */
    private static function scalar(object $db, string $sql): ?int
    {
        if (!method_exists($db, 'query') || !method_exists($db, 'fetchArray') || !method_exists($db, 'freeRecordSet')) {
            return null;
        }
        $result = $db->query($sql);
        if (!is_object($result) || (method_exists($db, 'isResultSet') && !$db->isResultSet($result))) {
            return null;
        }

        try {
            $row = $db->fetchArray($result);
            $value = is_array($row) ? reset($row) : null;

            return is_numeric($value) ? (int) $value : null;
        } finally {
            $db->freeRecordSet($result);
        }
    }

    /** A database or handler id as an int; anything not numeric is 0. */
    private static function id(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * @param array<mixed> $ids
     * @return list<int>
     */
    private static function normaliseIds(array $ids): array
    {
        $normalised = array_values(array_unique(array_filter(array_map(self::id(...), $ids), static fn(int $id): bool => $id > 0)));
        sort($normalised, SORT_NUMERIC);

        return $normalised;
    }
}
