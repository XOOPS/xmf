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

namespace Xmf\Versioning;

use Xmf\Event\EventBus;
use Xmf\Versioning\Event\VersionCreated;
use Xmf\Versioning\Event\VersionPruned;
use Xmf\Versioning\Event\VersionRestored;

/**
 * Manages content version snapshots for versionable Data Objects.
 *
 * Standalone service. Versioning is an explicit action controlled by the
 * module developer, not implicit on every save. All modules share one table,
 * so entity types need a unique name, for example 'publisher.item'.
 *
 * Usage:
 *   $vm = new VersionManager($db, $eventBus);
 *   $snapshot = $vm->createVersion($article, 'Published v2');
 *   $history  = $vm->getHistory($article->getEntityType(), $article->getEntityId());
 *   $diff     = $vm->diff($snapshot1->id, $snapshot2->id);
 *   $vm->restore($oldSnapshot, $article);
 *   $handler->insert($article); // persist the restored state
 *
 * @tier     infrastructure
 * @requires XoopsDatabase, EventBus (optional)
 */
class VersionManager
{
    private const TABLE = 'xmf_versions';
    private const DUPLICATE_KEY = 1062;
    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    /**
     * Create a version snapshot of the entity's current field values.
     *
     * The raw values are stored (format 'n'), so a restore gives back exactly
     * what was saved and not text prepared for display.
     *
     * @param VersionAwareInterface $entity    The versionable entity
     * @param string                $label     Human-readable version label
     * @param int                   $createdBy User ID creating this version
     *
     * @throws \InvalidArgumentException when the entity has not been saved yet
     * @throws \RuntimeException when the snapshot cannot be stored
     * @throws \JsonException    when a value is not valid UTF-8
     */
    public function createVersion(
        VersionAwareInterface $entity,
        string $label = '',
        int $createdBy = 0,
    ): VersionSnapshot {
        $entityType = $entity->getEntityType();
        $entityId = $entity->getEntityId();
        if ($entityId <= 0) {
            throw new \InvalidArgumentException("Save the {$entityType} first: it has no id yet");
        }
        $data = $this->captureData($entity);
        $now = time();

        $table = $this->db->prefix(self::TABLE);
        $snapshotJson = json_encode($data, JSON_THROW_ON_ERROR);

        $attempt = 0;
        do {
            $versionNumber = $this->getNextVersionNumber($entityType, $entityId);
            $sql = "INSERT INTO `{$table}` "
                 . "(`entity_type`, `entity_id`, `version_number`, `label`, `snapshot`, `created_by`, `created_at`) "
                 . "VALUES ("
                 . $this->db->quote($entityType) . ", "
                 . $entityId . ", "
                 . $versionNumber . ", "
                 . $this->db->quote($label) . ", "
                 . $this->db->quote($snapshotJson) . ", "
                 . $createdBy . ", "
                 . $now . ")";
            $saved = $this->db->exec($sql);
            // Another request took this number between the read and the insert.
            $retry = false === $saved && self::DUPLICATE_KEY === (int) $this->db->errno() && ++$attempt < self::MAX_ATTEMPTS;
        } while ($retry);

        if (false === $saved) {
            throw new \RuntimeException("Version of {$entityType} {$entityId} could not be saved: " . $this->db->error());
        }

        /** @var int $insertId */
        $insertId = $this->db->getInsertId();

        $snapshot = new VersionSnapshot(
            id: $insertId,
            entityType: $entityType,
            entityId: $entityId,
            versionNumber: $versionNumber,
            label: $label,
            data: $data,
            createdBy: $createdBy,
            createdAt: $now,
        );

        $this->eventBus?->dispatch(new VersionCreated(
            entityType: $entityType,
            entityId: $entityId,
            versionNumber: $versionNumber,
            label: $label,
        ));

        return $snapshot;
    }

    /**
     * Retrieve a specific version snapshot by its row ID.
     */
    public function getVersion(int $versionId): ?VersionSnapshot
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT * FROM `{$table}` WHERE `id` = {$versionId}";

        $result = $this->db->query($sql);
        if (is_bool($result)) {
            return null;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, mixed> $row */
        return $this->rowToSnapshot($row);
    }

    /**
     * Get the latest version snapshot for an entity.
     */
    public function getLatestVersion(string $entityType, int $entityId): ?VersionSnapshot
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT * FROM `{$table}` "
             . "WHERE `entity_type` = " . $this->db->quote($entityType)
             . " AND `entity_id` = {$entityId}"
             . " ORDER BY `version_number` DESC LIMIT 1";

        $result = $this->db->query($sql);
        if (is_bool($result)) {
            return null;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, mixed> $row */
        return $this->rowToSnapshot($row);
    }

    /**
     * Get the version history for an entity, newest first.
     *
     * @return VersionSnapshot[]
     */
    public function getHistory(string $entityType, int $entityId, int $limit = 50): array
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT * FROM `{$table}` "
             . "WHERE `entity_type` = " . $this->db->quote($entityType)
             . " AND `entity_id` = {$entityId}"
             . " ORDER BY `version_number` DESC"
             . " LIMIT {$limit}";

        $result = $this->db->query($sql);
        if (is_bool($result)) {
            return [];
        }

        /** @var \mysqli_result $result */
        $snapshots = [];
        while (($row = $this->db->fetchArray($result)) !== false) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $snapshots[] = $this->rowToSnapshot($row);
            }
        }
        $this->db->freeRecordSet($result);

        return $snapshots;
    }

    /**
     * Count the number of versions stored for an entity.
     */
    public function getVersionCount(string $entityType, int $entityId): int
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT COUNT(*) AS cnt FROM `{$table}` "
             . "WHERE `entity_type` = " . $this->db->quote($entityType)
             . " AND `entity_id` = {$entityId}";

        $result = $this->db->query($sql);
        if (is_bool($result)) {
            return 0;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return 0;
        }

        /** @var int|numeric-string $cnt */
        $cnt = $row['cnt'] ?? 0;

        return (int) $cnt;
    }

    /**
     * Compare two version snapshots by their row IDs.
     *
     * @throws \InvalidArgumentException if either version is not found
     */
    public function diff(int $versionId1, int $versionId2): VersionDiff
    {
        $from = $this->getVersion($versionId1);
        $to = $this->getVersion($versionId2);

        if ($from === null) {
            throw new \InvalidArgumentException("Version {$versionId1} not found");
        }
        if ($to === null) {
            throw new \InvalidArgumentException("Version {$versionId2} not found");
        }

        return VersionDiff::fromSnapshots($from, $to);
    }

    /**
     * Restore a snapshot's field values onto an entity via setVar().
     *
     * The entity is NOT persisted — the caller must save the entity
     * via repository/handler after restore.
     *
     * @param VersionSnapshot      $snapshot The version to restore
     * @param VersionAwareInterface $entity   The entity the version was taken from
     *
     * @throws \InvalidArgumentException if the version belongs to another entity
     */
    public function restore(VersionSnapshot $snapshot, VersionAwareInterface $entity): void
    {
        if ($snapshot->entityType !== $entity->getEntityType() || $snapshot->entityId !== $entity->getEntityId()) {
            throw new \InvalidArgumentException("Version {$snapshot->id} belongs to another entity");
        }

        $current = $this->getLatestVersion($entity->getEntityType(), $entity->getEntityId());

        foreach ($snapshot->data as $field => $value) {
            $entity->setVar($field, $value, true);
        }

        $this->eventBus?->dispatch(new VersionRestored(
            entityType: $entity->getEntityType(),
            entityId: $entity->getEntityId(),
            fromVersion: $snapshot->versionNumber,
            toVersion: $current !== null ? $current->versionNumber : 0,
        ));
    }

    /**
     * Delete old versions, keeping only the most recent $keepLast versions.
     *
     * @return int Number of versions deleted
     */
    public function prune(string $entityType, int $entityId, int $keepLast = 10): int
    {
        $total = $this->getVersionCount($entityType, $entityId);
        if ($total <= $keepLast) {
            return 0;
        }

        $table = $this->db->prefix(self::TABLE);

        // Find the version_number threshold: keep versions with the highest version_numbers
        $sql = "SELECT `version_number` FROM `{$table}` "
             . "WHERE `entity_type` = " . $this->db->quote($entityType)
             . " AND `entity_id` = {$entityId}"
             . " ORDER BY `version_number` DESC"
             . " LIMIT 1 OFFSET {$keepLast}";

        $result = $this->db->query($sql);
        if (is_bool($result)) {
            return 0;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return 0;
        }

        /** @var int|numeric-string $threshold */
        $threshold = $row['version_number'];

        $deleteSql = "DELETE FROM `{$table}` "
                   . "WHERE `entity_type` = " . $this->db->quote($entityType)
                   . " AND `entity_id` = {$entityId}"
                   . " AND `version_number` <= {$threshold}";

        if (false === $this->db->exec($deleteSql)) {
            return 0;
        }

        /** @var int $deleted */
        $deleted = $this->db->getAffectedRows();

        if ($deleted > 0) {
            $this->eventBus?->dispatch(new VersionPruned(
                entityType: $entityType,
                entityId: $entityId,
                prunedCount: $deleted,
                keptCount: $keepLast,
            ));
        }

        return $deleted;
    }

    /**
     * Delete all versions of one entity, or of a whole entity type.
     */
    public function deleteAll(string $entityType, ?int $entityId = null): bool
    {
        $sql = 'DELETE FROM `' . $this->db->prefix(self::TABLE) . '` WHERE `entity_type` = ' . $this->db->quote($entityType);
        if (null !== $entityId) {
            $sql .= " AND `entity_id` = {$entityId}";
        }

        return false !== $this->db->exec($sql);
    }

    /**
     * Create the shared versions table if it does not exist yet.
     *
     * Call it in the install and update functions of a module. Do not drop the
     * table on uninstall, because other modules may use it: call deleteAll().
     */
    public function createTable(): bool
    {
        return false !== $this->db->exec(self::createTableSql($this->db->prefix()));
    }

    /**
     * SQL to create the versions table.
     */
    public static function createTableSql(string $prefix = 'xoops'): string
    {
        $table = $prefix . '_' . self::TABLE;
        return <<<SQL
            CREATE TABLE IF NOT EXISTS `{$table}` (
                `id` INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
                `entity_type` VARCHAR(100) NOT NULL,
                `entity_id` INT(11) NOT NULL,
                `version_number` INT(11) NOT NULL DEFAULT 1,
                `label` VARCHAR(100) NOT NULL DEFAULT '',
                `snapshot` LONGTEXT NOT NULL,
                `created_by` INT(11) NOT NULL DEFAULT 0,
                `created_at` INT(11) NOT NULL,
                UNIQUE (`entity_type`, `entity_id`, `version_number`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            SQL;
    }

    private function getNextVersionNumber(string $entityType, int $entityId): int
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT MAX(`version_number`) AS max_ver FROM `{$table}` "
             . "WHERE `entity_type` = " . $this->db->quote($entityType)
             . " AND `entity_id` = {$entityId}";

        $result = $this->db->query($sql);
        if (is_bool($result)) {
            return 1;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row) || $row['max_ver'] === null) {
            return 1;
        }

        /** @var int|numeric-string $maxVer */
        $maxVer = $row['max_ver'];

        return ((int) $maxVer) + 1;
    }

    /**
     * Capture current field values from a versionable entity.
     *
     * @return array<string, mixed>
     */
    private function captureData(VersionAwareInterface $entity): array
    {
        $data = [];
        foreach ($entity->getVersionableFields() as $field) {
            $data[$field] = $entity->getVar($field, 'n');
        }
        return $data;
    }

    /**
     * Convert a database row to a VersionSnapshot value object.
     *
     * @param array<string, mixed> $row
     */
    private function rowToSnapshot(array $row): VersionSnapshot
    {
        /** @var string $snapshotJson */
        $snapshotJson = $row['snapshot'];
        /** @var array<string, mixed> $data */
        $data = json_decode($snapshotJson, true, 512, JSON_THROW_ON_ERROR);

        /** @var int|numeric-string $id */
        $id = $row['id'];
        /** @var string $entityType */
        $entityType = $row['entity_type'];
        /** @var int|numeric-string $entityId */
        $entityId = $row['entity_id'];
        /** @var int|numeric-string $versionNumber */
        $versionNumber = $row['version_number'];
        /** @var string $label */
        $label = $row['label'];
        /** @var int|numeric-string $createdBy */
        $createdBy = $row['created_by'];
        /** @var int|numeric-string $createdAt */
        $createdAt = $row['created_at'];

        return new VersionSnapshot(
            id: (int) $id,
            entityType: $entityType,
            entityId: (int) $entityId,
            versionNumber: (int) $versionNumber,
            label: $label,
            data: $data,
            createdBy: (int) $createdBy,
            createdAt: (int) $createdAt,
        );
    }
}
