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

use Xmf\Query\QueryBuilder;

/**
 * Domain-driven data access contract.
 *
 * @template T of \XoopsObject
 * @tier     core
 * @requires PHP 8.4+
 */
interface RepositoryInterface
{
    public function find(int|string $id): ?object;
    public function findAll(?QueryBuilder $query = null): array;
    public function findOne(QueryBuilder $query): ?object;
    public function save(object $entity): object;
    public function delete(object|int $entity): bool;
    public function count(?QueryBuilder $query = null): int;
    public function exists(int|string $id): bool;
}
