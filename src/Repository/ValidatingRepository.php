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
use Xmf\Query\QueryBuilder;
use Xmf\Validation\ValidationException;
use Xmf\Validation\Validator;

/**
 * Decorator that validates dirty fields before delegating to the inner Repository.
 *
 * Only validates fields that have changed (DirtyTrackable), so legacy-invalid
 * data that hasn't been touched won't trigger validation errors — preserving
 * backward compatibility with existing stored data.
 *
 * If the entity does NOT implement DirtyTrackable, validation is skipped entirely.
 *
 * @tier extended
 * @implements RepositoryInterface<\XoopsObject>
 */
final class ValidatingRepository implements RepositoryInterface
{
    public function __construct(private readonly Repository $inner, private readonly Validator $validator,)
    {
    }

    public function find(int|string $id): ?object
    {
        return $this->inner->find($id);
    }

    /** @return object[] */
    public function findAll(?QueryBuilder $query = null): array
    {
        return $this->inner->findAll($query);
    }

    public function findOne(QueryBuilder $query): ?object
    {
        return $this->inner->findOne($query);
    }

    public function save(object $entity): object
    {
        if ($entity instanceof DirtyTrackable) {
            $changedFields = $entity->getChangedFields();
            if ($changedFields !== []) {
            // Build full data snapshot for validation
                assert($entity instanceof \XoopsObject);
            /** @var array<string, mixed> $data */
                $data = [];
                $vars = $entity->getVars();
                foreach (array_keys($vars) as $key) {
                    $data[(string) $key] = $entity->getVar($key);
                }

                $result = $this->validator->validate($data);
                if (!$result->passed()) {
    // Only reject violations on dirty fields
                    $dirtySet = array_flip($changedFields);
                    $dirtyViolations = array_filter($result->getViolations(), static fn($v) => isset($dirtySet[$v->field]),);
                    if ($dirtyViolations !== []) {
                        throw new ValidationException(new \Xmf\Validation\ValidationResult(array_values($dirtyViolations)),);
                    }
                }
            }
        }

        return $this->inner->save($entity);
    }

    public function delete(object|int $entity): bool
    {
        return $this->inner->delete($entity);
    }

    public function count(?QueryBuilder $query = null): int
    {
        return $this->inner->count($query);
    }

    public function exists(int|string $id): bool
    {
        return $this->inner->exists($id);
    }

    public function transaction(callable $callback): mixed
    {
        return $this->inner->transaction($callback);
    }
}
