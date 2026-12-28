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

namespace Xmf\Crud;

use Xmf\Repository\RepositoryInterface;

/**
 * Convention-first CRUD service.
 *
 * Provides list/show/create/update/delete operations for any resource type.
 * Delegates persistence to Repository, authorization to ResourcePolicy,
 * and entity creation/mutation to injectable closures.
 *
 * Usage:
 *   $service = new ResourceService(
 *       repository: $postRepo,
 *       definition: $postDef,
 *       policy: new AllowAllResourcePolicy(),
 *       hydrator: fn(array $data) => createPost($data),
 *       filler: fn(object $entity, array $data) => fillPost($entity, $data),
 *   );
 *
 *   $list = $service->list(new ResourceQuery(page: 1, perPage: 10));
 *   $item = $service->show(42);
 *   $created = $service->create(['title' => 'Hello']);
 *   $updated = $service->update(42, ['title' => 'Updated']);
 *   $deleted = $service->delete(42);
 */
final class ResourceService
{
    /** @var \Closure(array<string, mixed>): object */
    private \Closure $hydrator;

    /** @var \Closure(object, array<string, mixed>): void */
    private \Closure $filler;

    /**
     * @param RepositoryInterface<\XoopsObject> $repository
     * @param \Closure(array<string, mixed>): object $hydrator Creates a new entity from data
     * @param \Closure(object, array<string, mixed>): void $filler Applies data changes to entity
     */
    public function __construct(
        private readonly RepositoryInterface $repository,
        private readonly ResourceDefinition $definition,
        private readonly ResourcePolicy $policy,
        callable $hydrator,
        callable $filler,
    ) {
        $this->hydrator = $hydrator(...);
        $this->filler = $filler(...);
    }

    /**
     * List resources with pagination and sorting.
     *
     * @param array<string, mixed> $context
     */
    public function list(ResourceQuery $query, array $context = []): ResourceResult
    {
        if (!$this->policy->canList($context)) {
            return ResourceResult::forbidden();
        }

        $total = $this->repository->count();
        /** @var array<object> $items */
        $items = $this->repository->findAll();

        $this->sortItems($items, $query->sortField, $query->sortDirection);

        $offset = $query->offset();
        $paged = array_slice($items, $offset, $query->perPage);

        return ResourceResult::ok($paged, 200, [
            'total' => $total,
            'page' => $query->page,
            'per_page' => $query->perPage,
            'total_pages' => $total > 0 ? (int) ceil($total / $query->perPage) : 1,
        ]);
    }

    /**
     * Show a single resource by ID.
     *
     * @param array<string, mixed> $context
     */
    public function show(int|string $id, array $context = []): ResourceResult
    {
        if (!$this->policy->canView($id, $context)) {
            return ResourceResult::forbidden();
        }

        $entity = $this->repository->find($id);
        if ($entity === null) {
            return ResourceResult::notFound();
        }

        return ResourceResult::ok($entity);
    }

    /**
     * Create a new resource from data.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $context
     */
    public function create(array $data, array $context = []): ResourceResult
    {
        if (!$this->policy->canCreate($data, $context)) {
            return ResourceResult::forbidden();
        }

        $entity = ($this->hydrator)($data);
        $saved = $this->repository->save($entity);

        return ResourceResult::ok($saved, 201);
    }

    /**
     * Update an existing resource.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $context
     */
    public function update(int|string $id, array $data, array $context = []): ResourceResult
    {
        if (!$this->policy->canUpdate($id, $data, $context)) {
            return ResourceResult::forbidden();
        }

        $entity = $this->repository->find($id);
        if ($entity === null) {
            return ResourceResult::notFound();
        }

        ($this->filler)($entity, $data);
        $saved = $this->repository->save($entity);

        return ResourceResult::ok($saved);
    }

    /**
     * Delete a resource by ID.
     *
     * @param array<string, mixed> $context
     */
    public function delete(int|string $id, array $context = []): ResourceResult
    {
        if (!$this->policy->canDelete($id, $context)) {
            return ResourceResult::forbidden();
        }

        $entity = $this->repository->find($id);
        if ($entity === null) {
            return ResourceResult::notFound();
        }

        $this->repository->delete($entity);

        return ResourceResult::ok(null);
    }

    /**
     * Sort items in-place by field and direction.
     *
     * @param array<object> $items
     */
    private function sortItems(array &$items, string $field, string $direction): void
    {
        $ascending = strtoupper($direction) === 'ASC';

        usort($items, static function (object $a, object $b) use ($field, $ascending): int {
            $va = self::extractValue($a, $field);
            $vb = self::extractValue($b, $field);

            $cmp = $va <=> $vb;

            return $ascending ? $cmp : -$cmp;
        });
    }

    /**
     * Extract a field value from an object (property, getter, or getVar).
     */
    private static function extractValue(object $object, string $field): int|string|float|null
    {
        // Direct property
        if (property_exists($object, $field)) {
            $val = $object->{$field};
            return is_int($val) || is_float($val) || is_string($val) ? $val : null;
        }

        // XoopsObject::getVar()
        if (method_exists($object, 'getVar')) {
            $val = $object->getVar($field);
            return is_int($val) || is_float($val) || is_string($val) ? $val : null;
        }

        // Getter method: getTitle(), getId(), etc.
        $getter = 'get' . ucfirst($field);
        if (method_exists($object, $getter)) {
            $val = $object->{$getter}();
            return is_int($val) || is_float($val) || is_string($val) ? $val : null;
        }

        return null;
    }
}
