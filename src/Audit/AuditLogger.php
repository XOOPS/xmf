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

namespace Xmf\Audit;

use Xmf\Audit\Event\AuditRecorded;
use Xmf\Event\EventBus;

/**
 * Central audit logging service — append-only change history.
 *
 * Records WHO did WHAT WHEN to which entity, with optional
 * before/after value snapshots stored as JSON.
 *
 * @tier     infrastructure
 */
class AuditLogger
{
    private const TABLE = 'xmf_audit_log';

    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    /**
     * Write an audit log entry.
     *
     * @param array<string, mixed> $oldValues
     * @param array<string, mixed> $newValues
     */
    public function log(
        int $actorId,
        string $actorIp,
        string $entityType,
        int $entityId,
        string $action,
        array $oldValues = [],
        array $newValues = [],
        string $module = '',
    ): AuditEntry {
        $table = $this->db->prefix(self::TABLE);
        $createdAt = time();

        $oldJson = $oldValues === [] ? '{}' : json_encode($oldValues, JSON_THROW_ON_ERROR);
        $newJson = $newValues === [] ? '{}' : json_encode($newValues, JSON_THROW_ON_ERROR);

        $sql = sprintf(
            'INSERT INTO `%s` (`actor_id`, `actor_ip`, `entity_type`, `entity_id`, `action`, `old_values`, `new_values`, `module`, `created_at`) VALUES (%d, %s, %s, %d, %s, %s, %s, %s, %d)',
            $table,
            $actorId,
            $this->db->quote($actorIp),
            $this->db->quote($entityType),
            $entityId,
            $this->db->quote($action),
            $this->db->quote($oldJson),
            $this->db->quote($newJson),
            $this->db->quote($module),
            $createdAt,
        );

        $this->db->exec($sql);
        $id = (int) $this->db->getInsertId();

        $entry = new AuditEntry(
            id: $id,
            actorId: $actorId,
            actorIp: $actorIp,
            entityType: $entityType,
            entityId: $entityId,
            action: $action,
            oldValues: $oldJson,
            newValues: $newJson,
            module: $module,
            createdAt: $createdAt,
        );

        if ($this->eventBus !== null) {
            $this->eventBus->dispatch(new AuditRecorded(
                actorId: $actorId,
                entityType: $entityType,
                entityId: $entityId,
                action: $action,
                module: $module,
                createdAt: $createdAt,
            ));
        }

        return $entry;
    }

    /**
     * Get audit entries for a specific entity.
     *
     * @return AuditEntry[]
     */
    public function getForEntity(string $entityType, int $entityId, int $limit = 50): array
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = sprintf(
            'SELECT * FROM `%s` WHERE `entity_type` = %s AND `entity_id` = %d ORDER BY `created_at` DESC LIMIT %d',
            $table,
            $this->db->quote($entityType),
            $entityId,
            $limit,
        );

        return $this->fetchEntries($sql);
    }

    /**
     * Get audit entries by actor.
     *
     * @return AuditEntry[]
     */
    public function getByActor(int $actorId, int $limit = 50): array
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = sprintf(
            'SELECT * FROM `%s` WHERE `actor_id` = %d ORDER BY `created_at` DESC LIMIT %d',
            $table,
            $actorId,
            $limit,
        );

        return $this->fetchEntries($sql);
    }

    /**
     * Query audit entries with flexible filters (AND logic).
     *
     * @return AuditEntry[]
     */
    public function query(AuditQuery $query): array
    {
        $table = $this->db->prefix(self::TABLE);
        $conditions = [];

        if ($query->actorId !== null) {
            $conditions[] = sprintf('`actor_id` = %d', $query->actorId);
        }
        if ($query->entityType !== null) {
            $conditions[] = sprintf('`entity_type` = %s', $this->db->quote($query->entityType));
        }
        if ($query->entityId !== null) {
            $conditions[] = sprintf('`entity_id` = %d', $query->entityId);
        }
        if ($query->action !== null) {
            $conditions[] = sprintf('`action` = %s', $this->db->quote($query->action));
        }
        if ($query->module !== null) {
            $conditions[] = sprintf('`module` = %s', $this->db->quote($query->module));
        }
        if ($query->since !== null) {
            $conditions[] = sprintf('`created_at` >= %d', $query->since);
        }
        if ($query->until !== null) {
            $conditions[] = sprintf('`created_at` <= %d', $query->until);
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $sql = sprintf(
            'SELECT * FROM `%s`%s ORDER BY `created_at` DESC LIMIT %d',
            $table,
            $where,
            $query->limit,
        );

        return $this->fetchEntries($sql);
    }

    /**
     * Purge entries older than the given threshold (default 90 days).
     *
     * @return int Number of rows deleted
     */
    public function prune(int $olderThan = 7776000): int
    {
        $table = $this->db->prefix(self::TABLE);
        $cutoff = time() - $olderThan;

        $sql = sprintf(
            'DELETE FROM `%s` WHERE `created_at` < %d',
            $table,
            $cutoff,
        );

        $this->db->exec($sql);

        return $this->db->getAffectedRows();
    }

    /**
     * Return the CREATE TABLE SQL for the audit log table.
     */
    public static function createTableSql(string $prefix = 'xoops'): string
    {
        return "CREATE TABLE IF NOT EXISTS `{$prefix}_xmf_audit_log` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `actor_id` INT(11) NOT NULL DEFAULT 0,
    `actor_ip` VARCHAR(45) NOT NULL DEFAULT '',
    `entity_type` VARCHAR(100) NOT NULL,
    `entity_id` INT(11) NOT NULL,
    `action` VARCHAR(50) NOT NULL,
    `old_values` TEXT NOT NULL DEFAULT '',
    `new_values` TEXT NOT NULL DEFAULT '',
    `module` VARCHAR(64) NOT NULL DEFAULT '',
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    }

    /**
     * Convert a database row to an AuditEntry.
     *
     * @param array<string, string|int> $row
     */
    private function rowToEntry(array $row): AuditEntry
    {
        return new AuditEntry(
            id: (int) $row['id'],
            actorId: (int) $row['actor_id'],
            actorIp: (string) $row['actor_ip'],
            entityType: (string) $row['entity_type'],
            entityId: (int) $row['entity_id'],
            action: (string) $row['action'],
            oldValues: (string) $row['old_values'],
            newValues: (string) $row['new_values'],
            module: (string) $row['module'],
            createdAt: (int) $row['created_at'],
        );
    }

    /**
     * Execute a query and return AuditEntry array.
     *
     * @return AuditEntry[]
     */
    private function fetchEntries(string $sql): array
    {
        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }
        /** @var \mysqli_result $result */

        $entries = [];
        while ($row = $this->db->fetchArray($result)) {
            /** @var array<string, string|int> $row */
            $entries[] = $this->rowToEntry($row);
        }

        return $entries;
    }
}
