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

use Xmf\Object\DirtyTrackable;
use Xmf\Object\DomainEventAwareInterface;
use Xmf\Query\QueryBuilder;

/**
 * Concrete Repository wrapping XoopsPersistableObjectHandler.
 *
 * This is the high-level Mapper API for module developers. It wraps the
 * Handler (XoopsPersistableObjectHandler) with:
 * - QueryBuilder integration (instead of raw CriteriaCompo)
 * - Change tracking for partial UPDATEs (via ChangeTrackingTrait on the Data Object)
 * - Domain event flushing after persistence (via DomainEventAwareInterface on the Data Object)
 *
 * Data Mapper flow for save():
 *   1. Receive Data Object (XoopsObject) — the entity holds state, NOT persistence logic
 *   2. Check dirty fields via ChangeTrackingTrait (if present)
 *   3. Delegate to Handler::insert() for actual DB persistence
 *   4. If entity implements DomainEventAwareInterface, flush events via EventBus
 *   5. Return the persisted entity
 *
 * @tier     extended
 * @requires PHP 8.4+
 */
class Repository implements RepositoryInterface
{
    public function __construct(
        private readonly \XoopsPersistableObjectHandler $handler,
        private readonly \XoopsDatabase $db,
        private readonly ?\Xmf\Event\EventBus $eventBus = null,
        private readonly bool $enablePartialUpdates = true,
    ) {
    }

    public function find(int|string $id): ?object
    {
        $result = $this->handler->get($id);
        return $result !== false ? $result : null;
    }

    /** @return object[] */
    public function findAll(?QueryBuilder $query = null): array
    {
        if ($query === null) {
            return $this->handler->getObjects();
        }

        $criteria = $this->queryCriteria($query);
        return $this->handler->getObjects($criteria);
    }

    public function findOne(QueryBuilder $query): ?object
    {
        $query->limit(1);
        $results = $this->findAll($query);
        return $results !== [] ? $results[0] : null;
    }

    /** @throws \RuntimeException when the handler does not save the object; no event is sent then */
    public function save(object $entity): object
    {
        /** @var \XoopsObject $entity */
        $isNew = !method_exists($entity, 'isNew') || $entity->isNew();
        $changedFields = [];
        $isDirty = true;

        if ($entity instanceof DirtyTrackable) {
            $isDirty = $entity->isDirty();
            $changedFields = $entity->getChangedFields();
        }

        // Skip noop UPDATEs for persisted entities with no changes.
        if (!$isNew && !$isDirty) {
            return $entity;
        }

        // If a handler offers partial-update support, prefer it for changed fields.
        if (
            $this->enablePartialUpdates
            && !$isNew
            && $changedFields !== []
            && method_exists($this->handler, 'insertPartial')
        ) {
            $saved = $this->handler->insertPartial($entity, $changedFields);
        } else {
            $saved = $this->handler->insert($entity);
        }
        // A handler answers with the key of the row. For a new row, an empty key means that it was not stored.
        if ($saved === false || ($isNew && in_array($saved, [0, '0', ''], true))) {
            throw new \RuntimeException(sprintf('The handler did not save an object of the class %s.', $entity::class));
        }

        // Flush domain events if the Data Object implements DomainEventAwareInterface.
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
            /** @var \XoopsObject $obj */
            return $this->handler->delete($obj);
        }

        /** @var \XoopsObject $entity */
        return $this->handler->delete($entity);
    }

    public function count(?QueryBuilder $query = null): int
    {
        if ($query === null) {
            return $this->handler->getCount();
        }

        $criteria = $this->queryCriteria($query);
        return $this->handler->getCount($criteria);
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

    private function queryCriteria(QueryBuilder $query): \CriteriaCompo
    {
        return $query->toCriteria();
    }
}
