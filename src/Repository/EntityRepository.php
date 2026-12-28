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

namespace Xmf\Repository;

use Xmf\Event\EventBus;
use Xmf\Object\DomainEventAwareInterface;
use Xmf\Query\QueryBuilder;

/**
 * Repository for plain #[Column]-annotated entity classes.
 *
 * Provides CRUD via reflection + direct SQL, snapshot-based dirty
 * tracking via WeakMap, lifecycle hooks, and domain event flushing.
 *
 * Replaces the Handler + Repository combo for entities that don't
 * extend XoopsObject.
 *
 * @tier extended
 */
class EntityRepository implements RepositoryInterface
{
    /** @var \WeakMap<object, array<string, mixed>> */
    private \WeakMap $snapshots;
    private EntityMetadata $meta;
/**
     * @param class-string $entityClass
     */
    public function __construct(protected readonly \XoopsDatabase $db, private readonly string $entityClass, private readonly ?EventBus $eventBus = null,)
    {
        $this->meta = EntityMetadata::for($entityClass);
        $this->snapshots = new \WeakMap();
    }

    public function find(int|string $id): ?object
    {
        $table = $this->prefixedTable();
        $pkCol = $this->meta->getPrimaryKeyColumn();
        $sql = sprintf('SELECT * FROM `%s` WHERE `%s` = %s LIMIT 1', $table, $pkCol, is_int($id) ? (string) $id : $this->db->quote((string) $id),);
        $result = $this->db->query($sql);
        if ($result === false) {
            return null;
        }

        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);
        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, mixed> $row */
        return $this->hydrateAndSnapshot($row);
    }

    /**
     * @return object[]
     */
    public function findAll(?QueryBuilder $query = null, int $limit = 0, int $offset = 0): array
    {
        if ($query !== null) {
            $rows = $query->execute($this->db);
        } else {
            $table = $this->prefixedTable();
            $sql = sprintf('SELECT * FROM `%s`', $table);
            if ($limit > 0) {
                $sql .= ' LIMIT ' . $limit;
                if ($offset > 0) {
                    $sql .= ' OFFSET ' . $offset;
                }
            }

            $result = $this->db->query($sql);
            if ($result === false) {
                return [];
            }

            $rows = [];
            while (is_array($row = $this->db->fetchArray($result))) {
            /** @var array<string, mixed> $row */
                        $rows[] = $row;
            }
            $this->db->freeRecordSet($result);
        }

        return array_map(fn(array $row): object => $this->hydrateAndSnapshot($row), $rows);
    }

    public function findOne(QueryBuilder $query): ?object
    {
        $query->limit(1);
        $results = $this->findAll($query);
        return $results !== [] ? $results[0] : null;
    }

    /**
     * Save the entity, then send its events.
     *
     * @throws \RuntimeException when the database refuses to save; no event is sent then
     */
    public function save(object $entity): object
    {
        return $this->persist($entity, false);
    }

    /**
     * Save the entity only when nobody has changed the same columns since it was read.
     *
     * Two members open the same page and press "Borrow". The first one gets the tool. For the second one,
     * the tool is no longer as it was on the page:
     *
     *     try {
     *         $tools->saveIfUnchanged($tool);
     *     } catch (OptimisticLockException) {
     *         // Somebody was faster: read the tool again.
     *     }
     *
     * Only the columns that this entity changes are compared, so changes of other columns do not matter.
     * Do not use it for columns of the types FLOAT and DOUBLE: a database cannot compare them exactly.
     * A new entity is saved as with save().
     *
     * @param object $entity a new entity, or one that was read with this repository
     * @return object the same entity
     *
     * @throws OptimisticLockException when a column has another value now, or the row is gone
     * @throws \LogicException         when the entity was not read with this repository, or has another key now
     * @throws \RuntimeException       when the database refuses to save
     */
    public function saveIfUnchanged(object $entity): object
    {
        return $this->persist($entity, true);
    }

    private function persist(object $entity, bool $onlyIfUnchanged): object
    {
        $pkValue = $this->meta->getColumnValue($entity, $this->meta->getPrimaryKeyColumn());
        $isNew = $pkValue === 0 || $pkValue === null;
        if (!$isNew && $onlyIfUnchanged && !isset($this->snapshots[$entity])) {
            throw new \LogicException(sprintf('%s was not read with this repository, so nobody knows what has changed.', $entity::class));
        }
        if (!$this->beforeSave($entity)) {
            return $entity;
        }

        if ($isNew) {
            $this->doInsert($entity);
        } else {
            $this->doUpdate($entity, $onlyIfUnchanged);
        }

        // What is in the table now is the base for the next comparison, also when a hook or listener fails.
        $this->snapshots[$entity] = $this->meta->extractRow($entity);
        $this->afterSave($entity, $isNew);

        if ($this->eventBus !== null && $entity instanceof DomainEventAwareInterface) {
            foreach ($entity->releaseEvents() as $event) {
                $this->eventBus->dispatch($event);
            }
        }

        return $entity;
    }

    public function delete(object|int $entity): bool
    {
        if (is_int($entity)) {
            $obj = $this->find($entity);
            if ($obj === null) {
                return false;
            }
            $entity = $obj;
        }

        if (!$this->beforeDelete($entity)) {
            return false;
        }

        $pkCol = $this->meta->getPrimaryKeyColumn();
        $pkValue = $this->meta->getColumnValue($entity, $pkCol);
        $table = $this->prefixedTable();
        $sql = sprintf('DELETE FROM `%s` WHERE `%s` = %s', $table, $pkCol, is_int($pkValue) ? (string) $pkValue : $this->db->quote((string) $pkValue),);
        $result = $this->db->exec($sql);
        if ($result !== false) {
            $this->afterDelete($entity);
        // Flush domain events
            if ($this->eventBus !== null && $entity instanceof DomainEventAwareInterface) {
                foreach ($entity->releaseEvents() as $event) {
                    $this->eventBus->dispatch($event);
                }
            }

            return true;
        }

        return false;
    }

    public function count(?QueryBuilder $query = null): int
    {
        if ($query !== null) {
            $rows = $query->select('COUNT(*) AS cnt')->execute($this->db);
            return (int) ($rows[0]['cnt'] ?? 0);
        }

        $table = $this->prefixedTable();
        $sql = sprintf('SELECT COUNT(*) AS cnt FROM `%s`', $table);
        $result = $this->db->query($sql);
        if ($result === false) {
            return 0;
        }

        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);
        return is_array($row) ? (int) ($row['cnt'] ?? 0) : 0;
    }

    public function exists(int|string $id): bool
    {
        return $this->find($id) !== null;
    }

    public function transaction(callable $callback): mixed
    {
        $started = $this->db->exec('BEGIN') !== false;
        try {
            $result = $callback($this);
            if ($started && $this->db->exec('COMMIT') === false) {
                throw new \RuntimeException('Failed to commit repository transaction.');
            }

            return $result;
        } catch (\Throwable $e) {
            if ($started) {
                $this->db->exec('ROLLBACK');
            }
            throw $e;
        }
    }

    /**
     * Get the table name with XOOPS prefix.
     */
    public function prefixedTable(): string
    {
        return $this->db->prefix($this->meta->getTableName());
    }

    /**
     * Get the entity metadata.
     */
    public function getMetadata(): EntityMetadata
    {
        return $this->meta;
    }

    /**
     * Create a QueryBuilder pre-configured for this entity's table.
     */
    public function query(): QueryBuilder
    {
        return QueryBuilder::for($this->prefixedTable());
    }

    // -- Lifecycle hooks (override in subclasses) --

    protected function beforeSave(object $entity): bool
    {
        return true;
    }

    protected function afterSave(object $entity, bool $isNew): void
    {
    }

    protected function beforeDelete(object $entity): bool
    {
        return true;
    }

    protected function afterDelete(object $entity): void
    {
    }

    // -- Internal persistence methods --

    private function doInsert(object $entity): void
    {
        $row = $this->meta->extractRow($entity);
        $table = $this->prefixedTable();
        $pkCol = $this->meta->getPrimaryKeyColumn();
// Skip auto-increment PK on INSERT
        if ($this->meta->isPrimaryKeyAutoIncrement()) {
            unset($row[$pkCol]);
        }

        $columns = array_keys($row);
        $values = [];
        foreach ($row as $value) {
            $values[] = $this->quoteValue($value);
        }

        $sql = sprintf('INSERT INTO `%s` (`%s`) VALUES (%s)', $table, implode('`, `', $columns), implode(', ', $values),);
        $this->execOrFail($sql);
// Set auto-increment ID back on entity
        if ($this->meta->isPrimaryKeyAutoIncrement()) {
            $lastId = (int) $this->db->getInsertId();
            $this->meta->setColumnValue($entity, $pkCol, $lastId);
        }
    }

    private function doUpdate(object $entity, bool $onlyIfUnchanged): void
    {
        $currentRow = $this->meta->extractRow($entity);
        $pkCol = $this->meta->getPrimaryKeyColumn();
        $pkValue = $currentRow[$pkCol];
        $table = $this->prefixedTable();
        $snapshot = $this->snapshots[$entity] ?? null;
        if ($onlyIfUnchanged && ($snapshot[$pkCol] ?? null) !== $pkValue) {
            // Another key is another row, and nobody has read that one.
            throw new \LogicException(sprintf('The key of %s was changed.', $entity::class));
        }
        $dirtyColumns = $this->changedColumns($currentRow, $snapshot);
        unset($dirtyColumns[$pkCol]);

        // Nothing changed — skip SQL
        if ($dirtyColumns === []) {
            return;
        }

        $setParts = [];
        foreach ($dirtyColumns as $col => $value) {
            $setParts[] = sprintf('`%s` = %s', $col, $this->quoteValue($value));
        }

        $sql = sprintf('UPDATE `%s` SET %s WHERE `%s` = %s', $table, implode(', ', $setParts), $pkCol, is_int($pkValue) ? (string) $pkValue : $this->db->quote((string) $pkValue),);
        if ($onlyIfUnchanged && $snapshot !== null) {
            foreach (array_keys($dirtyColumns) as $col) {
                $sql .= ' AND ' . $this->isStill($col, $snapshot[$col] ?? null);
            }
        }
        $this->execOrFail($sql);
        // Every changed column gets another value, so a row that was found is also a row that was changed.
        if ($onlyIfUnchanged && $this->db->getAffectedRows() < 1) {
            throw new OptimisticLockException($entity::class, is_scalar($pkValue) ? (string) $pkValue : '');
        }
    }

    /**
     * @param array<string, mixed>      $row
     * @param array<string, mixed>|null $snapshot null = not read with this repository, so every column counts
     * @return array<string, mixed>
     */
    private function changedColumns(array $row, ?array $snapshot): array
    {
        if ($snapshot === null) {
            return $row;
        }

        // Loose comparison, because the database gives texts for numbers
        return array_filter(
            $row,
            static fn(mixed $value, string $col): bool => !array_key_exists($col, $snapshot) || $snapshot[$col] != $value,
            ARRAY_FILTER_USE_BOTH,
        );
    }

    private function isStill(string $col, mixed $old): string
    {
        if ($old === null) {
            return "`{$col}` IS NULL";
        }
        // For most columns of MySQL, 'Anna' = 'anna'. Texts are compared exactly, numbers as numbers.
        if (is_string($old) && !is_numeric($old) && $this->db instanceof \XoopsMySQLDatabase) {
            return "CAST(`{$col}` AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_bin = " . $this->quoteValue($old);
        }

        return "`{$col}` = " . $this->quoteValue($old);
    }

    /** The text of the database can hold values of the row, so it is not a part of the message. */
    private function execOrFail(string $sql): void
    {
        if ($this->db->exec($sql) === false) {
            throw new \RuntimeException(sprintf('The database did not save a row in the table "%s" (error %d).', $this->meta->getTableName(), (int) $this->db->errno()));
        }
    }

    private function quoteValue(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            return (string) $value;
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return $this->db->quote((string) $value);
    }

    /**
     * @param array<string, mixed> $row
     */
    protected function hydrateAndSnapshot(array $row): object
    {
        $entity = $this->meta->hydrateEntity($this->entityClass, $row);
        $this->snapshots[$entity] = $this->meta->extractRow($entity);
        return $entity;
    }
}
