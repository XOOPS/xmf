<?php

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * Per-user (and optional per-group) Grant/Deny rows that core group_permission
 * cannot express. item_id uses the gperm_itemid convention of PermissionScope.
 */
final class CapabilityAssignmentStore
{
    public const TABLE = 'xmf_permission_assignments';

    /** MySQL error number of a missing table. */
    private const NO_SUCH_TABLE = 1146;

    /** MySQL error number of a missing column. */
    private const NO_SUCH_COLUMN = 1054;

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
        $sql = "CREATE TABLE IF NOT EXISTS `{$table}` ("
               . '`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,'
               . '`module_id` INT UNSIGNED NOT NULL,'
               . '`item_id` INT UNSIGNED NOT NULL DEFAULT 1,'
               . '`capability_name` VARCHAR(100) NOT NULL,'
               . '`subject_type` VARCHAR(16) NOT NULL,'
               . '`subject_id` INT UNSIGNED NOT NULL,'
            . "`decision` VARCHAR(8) NOT NULL DEFAULT 'grant',"
               . '`actor_user_id` INT UNSIGNED NULL DEFAULT NULL,'
            . "`reason` VARCHAR(255) NOT NULL DEFAULT '',"
               . '`created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,'
               . '`updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,'
               . 'PRIMARY KEY (`id`),'
               . 'UNIQUE (`module_id`, `item_id`, `capability_name`, `subject_type`, `subject_id`)'
               . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        return $this->db->exec($sql) !== false && $this->addItemColumn($table);
    }

    /**
     * Tables that an XMF 2.0 from before the first alpha has created have no item_id. Their rows are
     * rights for the whole module, which is what the default value says.
     */
    private function addItemColumn(string $table): bool
    {
        if (!$this->db instanceof \XoopsMySQLDatabase || $this->hasItemColumn($table)) {
            return true;
        }

        $changes = ['ADD COLUMN `item_id` INT UNSIGNED NOT NULL DEFAULT ' . PermissionScope::MODULE_ITEM_ID . ' AFTER `module_id`'];
        // The old unique key would allow one item only.
        $keys = [];
        foreach ($this->rows("SHOW INDEX FROM `{$table}` WHERE `Non_unique` = 0") as ['Key_name' => $key, 'Column_name' => $column]) {
            if (is_string($key)) {
                $keys[$key][] = $column;
            }
        }
        foreach (array_keys($keys, ['module_id', 'capability_name', 'subject_type', 'subject_id'], true) as $key) {
            $changes[] = 'DROP INDEX `' . str_replace('`', '``', (string) $key) . '`';
        }
        $changes[] = 'ADD UNIQUE (`module_id`, `item_id`, `capability_name`, `subject_type`, `subject_id`)';

        // Two visitors can find the old table at the same time: the second change fails, but the column is there.
        return $this->db->exec("ALTER TABLE `{$table}` " . implode(', ', $changes)) !== false || $this->hasItemColumn($table);
    }

    /** @phpstan-impure another visitor can change the table */
    private function hasItemColumn(string $table): bool
    {
        return $this->rows("SHOW COLUMNS FROM `{$table}` LIKE 'item_id'") !== [];
    }

    /** @return list<array<mixed>> */
    private function rows(string $sql): array
    {
        $rows = [];
        $result = $this->db->query($sql);
        while ($result !== false && is_array($row = $this->db->fetchArray($result))) {
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param list<int>|null $itemIds null = every item
     * @return list<PermissionAssignment>
     */
    public function assignmentsForModule(int $moduleId, ?array $itemIds = null): array
    {
        if ($itemIds === []) {
            return [];
        }

        return $this->select(
            '`module_id` = ' . $moduleId
            . ($itemIds === null ? '' : ' AND `item_id` IN (' . implode(', ', array_map('intval', $itemIds)) . ')'),
        );
    }

    /**
     * Every row of one subject (all items and capabilities) in one module.
     *
     * @return list<PermissionAssignment>
     */
    public function assignmentsForSubject(int $moduleId, PermissionSubjectType $subjectType, int $subjectId): array
    {
        return $this->select(
            '`module_id` = ' . $moduleId
            . ' AND `subject_type` = ' . $this->db->quote($subjectType->value)
            . ' AND `subject_id` = ' . $subjectId,
        );
    }

    /**
     * @return list<PermissionAssignment>
     *
     * @throws PermissionReadException when the rows could not be read
     */
    private function select(string $where): array
    {
        $table = $this->db->prefix($this->tableName);
        $sql = 'SELECT `item_id`, `subject_type`, `subject_id`, `capability_name`, `decision`'
               . " FROM `{$table}` WHERE " . $where
               . ' ORDER BY `item_id`, `subject_type`, `subject_id`, `capability_name`';
        $result = $this->db->query($sql);
        if ($result === false && (int) $this->db->errno() === self::NO_SUCH_COLUMN && $this->ensureSchema()) {
            $result = $this->db->query($sql);
        }
        if ($result === false) {
            // No table yet means that nothing was ever stored. Any other failure must
            // not look like "no rows": a stored denial would be ignored.
            if ((int) $this->db->errno() !== self::NO_SUCH_TABLE) {
                throw new PermissionReadException('Could not read the table "' . $this->tableName . '".');
            }

            return [];
        }

        $assignments = [];
        while (false !== ($row = $this->db->fetchArray($result))) {
            $subjectType = PermissionSubjectType::tryFrom((string) ($row['subject_type'] ?? ''));
            $decision = PermissionDecision::tryFrom((string) ($row['decision'] ?? ''));
            if ($subjectType === null || $decision === null) {
                continue;
            }

            $assignments[] = new PermissionAssignment(
                $subjectType,
                (int) $row['subject_id'],
                (string) $row['capability_name'],
                $decision,
                (int) $row['item_id'],
            );
        }

        return $assignments;
    }

    /**
     * @return list<PermissionAssignment>
     */
    public function assignmentsForSubjectType(
        int $moduleId,
        PermissionSubjectType $subjectType,
        int $itemId = PermissionScope::MODULE_ITEM_ID,
    ): array {
        return array_values(array_filter(
            $this->assignmentsForModule($moduleId, [$itemId]),
            static fn(PermissionAssignment $assignment): bool => $assignment->subjectType === $subjectType,
        ));
    }

    /**
     * Replace one subject type's rows of one item, atomically.
     *
     * Assignments for another subject type, item or capability are ignored.
     *
     * @param list<PermissionAssignment> $assignments
     * @param list<string>|null          $capabilityNames the capabilities being replaced; null = all of the item.
     *                                                    Pass them when several scopes or matrices share item ids.
     */
    public function replaceAssignments(
        int $moduleId,
        PermissionSubjectType $subjectType,
        array $assignments,
        ?int $actorUserId = null,
        string $reason = '',
        int $itemId = PermissionScope::MODULE_ITEM_ID,
        ?array $capabilityNames = null,
    ): bool {
        if ($capabilityNames === []) {
            return true;
        }
        if ($this->db->exec('BEGIN') === false) {
            return false;
        }
        try {
            $ok = $this->writeItem($moduleId, $subjectType, $assignments, $actorUserId, $reason, $itemId, $capabilityNames);
        } catch (\Throwable) {
            // mysqli (PHP 8.1+ default) and PDO throw instead of returning false.
            $ok = false;
        }
        if (!$ok) {
            $this->db->exec('ROLLBACK');

            return false;
        }

        return $this->db->exec('COMMIT') !== false;
    }

    /**
     * @param list<PermissionAssignment> $assignments
     * @param list<string>|null          $capabilityNames
     */
    private function writeItem(
        int $moduleId,
        PermissionSubjectType $subjectType,
        array $assignments,
        ?int $actorUserId,
        string $reason,
        int $itemId,
        ?array $capabilityNames,
    ): bool {
        $table = $this->db->prefix($this->tableName);
        $ok = $this->db->exec(
            "DELETE FROM `{$table}` WHERE `module_id` = " . $moduleId
            . ' AND `item_id` = ' . $itemId
            . ' AND `subject_type` = ' . $this->db->quote($subjectType->value)
            . $this->capabilityFilter($capabilityNames),
        ) !== false;

        $managed = $capabilityNames === null ? null : array_fill_keys($capabilityNames, true);
        $now = date('Y-m-d H:i:s');
        foreach ($assignments as $assignment) {
            if (!$ok) {
                break;
            }
            if (
                $assignment->subjectType !== $subjectType
                || $assignment->itemId !== $itemId
                || ($managed !== null && !isset($managed[$assignment->capability]))
            ) {
                continue;
            }

            $ok = $this->db->exec(
                "INSERT INTO `{$table}`"
                . ' (`module_id`, `item_id`, `capability_name`, `subject_type`, `subject_id`, `decision`, `actor_user_id`, `reason`, `created`, `updated`)'
                . ' VALUES ('
                . $moduleId . ', '
                . $itemId . ', '
                . $this->db->quote($assignment->capability) . ', '
                . $this->db->quote($assignment->subjectType->value) . ', '
                . $assignment->subjectId . ', '
                . $this->db->quote($assignment->decision->value) . ', '
                . ($actorUserId !== null ? $actorUserId : 'NULL') . ', '
                . $this->db->quote($reason) . ', '
                . $this->db->quote($now) . ', '
                . $this->db->quote($now)
                . ')',
            ) !== false;
        }

        return $ok;
    }

    /**
     * Delete the rows of one item (all subject types), e.g. when an item
     * stops having its own rights or is deleted.
     *
     * @param list<string>|null $capabilityNames only these capabilities; null = all of the item
     */
    public function deleteItem(int $moduleId, int $itemId, ?array $capabilityNames = null): bool
    {
        if ($capabilityNames === []) {
            return true;
        }
        $table = $this->db->prefix($this->tableName);

        return $this->db->exec(
            "DELETE FROM `{$table}` WHERE `module_id` = " . $moduleId . ' AND `item_id` = ' . $itemId
            . $this->capabilityFilter($capabilityNames),
        ) !== false;
    }

    /** @param list<string>|null $capabilityNames */
    private function capabilityFilter(?array $capabilityNames): string
    {
        if ($capabilityNames === null) {
            return '';
        }

        return ' AND `capability_name` IN ('
            . implode(', ', array_map(fn(string $name): string => $this->db->quote($name), $capabilityNames)) . ')';
    }
}
