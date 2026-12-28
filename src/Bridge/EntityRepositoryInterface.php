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

namespace Xmf\Bridge;

/**
 * The modern-side contract HandlerToRepositoryBridge delegates to
 * (strangler-fig bridge, Pillar B).
 *
 * Implementations own persistence entirely (Data Mapper): XBO repositories,
 * QueryBuilder-backed repositories, or in-memory fakes in tests. Criteria
 * arrive pre-translated as a TranslatedCriteria — the constrained common
 * subset — never as raw CriteriaElement trees.
 *
 * @tier extended
 */
interface EntityRepositoryInterface
{
    public function find(int $id): ?object;

    /**
     * Persist and return the entity (a NEW entity comes back carrying its
     * generated identity).
     *
     * @param bool|null $isNew overrides the entity's own newness (the bridge
     *                         passes the XoopsObject isNew() flag); null falls
     *                         back to the entity.
     */
    public function save(object $entity, ?bool $isNew = null): object;

    public function delete(object $entity): bool;

    /** @return list<object> */
    public function findBy(TranslatedCriteria $criteria): array;

    public function countBy(TranslatedCriteria $criteria): int;
}
