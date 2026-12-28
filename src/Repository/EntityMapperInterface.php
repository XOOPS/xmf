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

/**
 * Maps between plain PHP domain entities and database row arrays.
 *
 * Used by repositories that work with DDD-style entities rather than
 * XoopsObject subclasses. The mapper knows how to hydrate a domain
 * entity from a database row and dehydrate it back for persistence.
 *
 * Implementations should handle type coercion (e.g., string→int for
 * database columns) and any field name transformations.
 *
 * @template T of object
 * @tier     core
 */
interface EntityMapperInterface
{
    /**
     * Hydrate a domain entity from a database row.
     *
     * @param array<string, mixed> $row Raw database row
     *
     * @return T The hydrated domain entity
     */
    public function toDomain(array $row): object;

    /**
     * Hydrate a collection of domain entities from database rows.
     *
     * @param list<array<string, mixed>> $rows Raw database rows
     *
     * @return list<T> Hydrated domain entities
     */
    public function toDomainCollection(array $rows): array;

    /**
     * Extract insert data from a domain entity.
     *
     * Returns an associative array of column => value pairs suitable
     * for an INSERT statement. May omit auto-increment columns.
     *
     * @param T $entity The domain entity
     *
     * @return array<string, mixed> Column-value pairs for INSERT
     */
    public function toInsertData(object $entity): array;

    /**
     * Extract update data from a domain entity.
     *
     * Returns an associative array of column => value pairs suitable
     * for an UPDATE statement. May include only dirty/changed fields
     * if the entity supports change tracking.
     *
     * @param T $entity The domain entity
     *
     * @return array<string, mixed> Column-value pairs for UPDATE
     */
    public function toUpdateData(object $entity): array;
}
