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

namespace Xmf\Testing;

/**
 * Generic in-memory repository for testing.
 *
 * Stores entities in a PHP array — no database needed.
 * Works with both plain PHP objects (property-based ID) and
 * XoopsObject subclasses (getVar-based ID).
 *
 * Usage in tests:
 *   $repo = new InMemoryRepository('id');
 *   $repo->save($entity);
 *   $found = $repo->find(1);
 *
 * For XoopsObject entities:
 *   $repo = new InMemoryRepository('post_id', useGetVar: true);
 *   $repo->save($post);
 *
 * @template T of object
 */
class InMemoryRepository
{
    /** @var array<string|int, T> */
    private array $store = [];

    private int $nextId = 1;

    public function __construct(
        private readonly string $idProperty = 'id',
        private readonly bool $useGetVar = false,
    ) {
    }

    /**
     * Save an entity to the in-memory store.
     *
     * If the entity has no ID (0, null, or empty string), one is auto-assigned.
     *
     * @param T $entity
     */
    public function save(object $entity): void
    {
        $id = $this->getId($entity);

        if ($id === 0 || $id === null || $id === '') {
            $newId = $this->nextId++;
            $this->setId($entity, $newId);
            $id = $newId;
        }

        $this->store[$id] = $entity;
    }

    /**
     * Find an entity by its ID.
     *
     * @return T|null
     */
    public function find(int|string $id): ?object
    {
        return $this->store[$id] ?? null;
    }

    /**
     * Return all stored entities.
     *
     * @return list<T>
     */
    public function findAll(): array
    {
        return array_values($this->store);
    }

    /**
     * Delete an entity by ID.
     */
    public function delete(int|string $id): bool
    {
        if (!isset($this->store[$id])) {
            return false;
        }

        unset($this->store[$id]);
        return true;
    }

    /**
     * Return the number of stored entities.
     */
    public function count(): int
    {
        return count($this->store);
    }

    /**
     * Check if an entity with the given ID exists.
     */
    public function exists(int|string $id): bool
    {
        return isset($this->store[$id]);
    }

    /**
     * Remove all entities and reset the auto-increment counter.
     */
    public function clear(): void
    {
        $this->store = [];
        $this->nextId = 1;
    }

    /**
     * Find all entities matching a predicate.
     *
     * @param callable(T): bool $predicate
     * @return list<T>
     */
    public function findWhere(callable $predicate): array
    {
        return array_values(array_filter($this->store, $predicate));
    }

    private function getId(object $entity): mixed
    {
        if ($this->useGetVar && method_exists($entity, 'getVar')) {
            return $entity->getVar($this->idProperty);
        }

        $ref = new \ReflectionProperty($entity, $this->idProperty);
        return $ref->getValue($entity);
    }

    private function setId(object $entity, int $id): void
    {
        if ($this->useGetVar && method_exists($entity, 'setVar')) {
            $entity->setVar($this->idProperty, $id);
            return;
        }

        $ref = new \ReflectionProperty($entity, $this->idProperty);
        $ref->setValue($entity, $id);
    }
}
