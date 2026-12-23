<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * Remembers which items of a scope have their own rights.
 *
 * Core group_permission cannot tell "own rights, nobody granted" from
 * "inherit": both are zero rows. A row here is that difference.
 */
final class PermissionScopeStore
{
    public const TABLE = 'xmf_permission_scopes';

    /** MySQL error number of a missing table. */
    private const NO_SUCH_TABLE = 1146;

    /** @var array<string, array<int, true>> "moduleId:scope" => item ids */
    private array $cache = [];

    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly string $tableName = self::TABLE,
    ) {
    }

    public static function fromXoops(): self
    {
        return new self(\XoopsDatabaseFactory::getDatabaseConnection());
    }

    public function ensureSchema(): bool
    {
        $table = $this->db->prefix($this->tableName);

        return $this->db->exec(
            "CREATE TABLE IF NOT EXISTS `{$table}` ("
            . '`module_id` INT UNSIGNED NOT NULL,'
            . '`scope` VARCHAR(32) NOT NULL,'
            . '`item_id` INT UNSIGNED NOT NULL,'
            . 'PRIMARY KEY (`module_id`, `scope`, `item_id`)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        ) !== false;
    }

    /**
     * @return array<int, true> item ids with their own rights
     *
     * @throws PermissionReadException when the rows could not be read
     */
    public function ownItems(int $moduleId, string $scope): array
    {
        $key = $moduleId . ':' . $scope;
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $table = $this->db->prefix($this->tableName);
        $sql = "SELECT `item_id` FROM `{$table}` WHERE `module_id` = " . $moduleId
            . ' AND `scope` = ' . $this->db->quote($scope);
        $result = $this->db->query($sql);
        if ($result === false) {
            // No table yet means that nothing was ever stored. Any other failure must
            // not look like "no rows": a stored denial would be ignored.
            if ((int) $this->db->errno() !== self::NO_SUCH_TABLE) {
                throw new PermissionReadException('Could not read the table "' . $this->tableName . '".');
            }

            return [];
        }

        $items = [];
        while (false !== ($row = $this->db->fetchArray($result))) {
            $items[(int) $row['item_id']] = true;
        }

        return $this->cache[$key] = $items;
    }

    /** Drop the cached own-rights lists (another writer may have changed them). */
    public function forget(): void
    {
        $this->cache = [];
    }

    public function hasOwnRights(int $moduleId, PermissionScope $scope, int $itemId): bool
    {
        return isset($this->ownItems($moduleId, $scope->name)[$itemId]);
    }

    /**
     * The item whose rights apply to $itemId: the nearest of the item and its
     * ancestors with own rights, else PermissionScope::DEFAULT_ITEM_ID.
     */
    public function sourceItemId(int $moduleId, PermissionScope $scope, int $itemId): int
    {
        $own = $this->ownItems($moduleId, $scope->name);
        foreach ($scope->path($itemId) as $candidate) {
            if (isset($own[$candidate])) {
                return $candidate;
            }
        }

        return PermissionScope::DEFAULT_ITEM_ID;
    }

    public function setOwnRights(int $moduleId, PermissionScope $scope, int $itemId, bool $own): bool
    {
        if ($itemId <= 0) {
            throw new \InvalidArgumentException('Only items (id > 0) can have own rights; the defaults live at item 0.');
        }

        $table = $this->db->prefix($this->tableName);
        unset($this->cache[$moduleId . ':' . $scope->name]);
        // Never delete first when switching on: a failed insert would drop the own rights.
        if ($own && $this->hasOwnRights($moduleId, $scope, $itemId)) {
            return true;
        }
        $ok = $this->db->exec(
            $own
                ? "INSERT INTO `{$table}` (`module_id`, `scope`, `item_id`) VALUES ("
                    . $moduleId . ', ' . $this->db->quote($scope->name) . ', ' . $itemId . ')'
                : "DELETE FROM `{$table}` WHERE `module_id` = " . $moduleId
                    . ' AND `scope` = ' . $this->db->quote($scope->name)
                    . ' AND `item_id` = ' . $itemId,
        ) !== false;
        unset($this->cache[$moduleId . ':' . $scope->name]);

        return $ok;
    }
}
