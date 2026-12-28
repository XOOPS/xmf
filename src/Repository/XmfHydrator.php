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

use Xmf\Attribute\Column;
use Xmf\Object\DirtyTrackable;

/**
 * Hydrates entities from database rows.
 *
 * If the entity class implements HydratableEntity, uses fromRow() for
 * type-safe reconstitution. Otherwise falls back to reflection.
 *
 * Constitution III: Hydration NEVER throws, NEVER validates, NEVER corrects.
 *
 * @tier extended
 */
final class XmfHydrator
{
    /**
     * Hydrate a single entity from a database row.
     *
     * @param class-string $entityClass
     * @param array<string, mixed> $row
     */
    public function hydrate(string $entityClass, array $row): object
    {
        if (is_subclass_of($entityClass, HydratableEntity::class)) {
/** @var HydratableEntity $entity */
            $entity = $entityClass::fromRow($row);
            $entity->initializeTrackingBaseline();
            return $entity;
        }

        // #[Column]-annotated plain entities: use EntityMetadata for column→property mapping
        if (self::hasColumnAttributes($entityClass)) {
            return EntityMetadata::for($entityClass)->hydrateEntity($entityClass, $row);
        }

        // Fallback: reflection-based hydration for non-HydratableEntity classes
        $ref = new \ReflectionClass($entityClass);
        $entity = $ref->newInstanceWithoutConstructor();
        foreach ($row as $key => $value) {
            if ($ref->hasProperty($key)) {
                $prop = $ref->getProperty($key);
                $prop->setAccessible(true);
                $prop->setValue($entity, $value);
            } elseif (method_exists($entity, 'setVar')) {
                $entity->setVar($key, $value);
            }
        }

        // Initialize tracking baseline if the entity supports it
        if ($entity instanceof DirtyTrackable && method_exists($entity, 'resetChangeTracking')) {
            $entity->resetChangeTracking();
        }

        return $entity;
    }

    /**
     * Check if a class has any #[Column]-annotated properties.
     *
     * @param class-string $entityClass
     */
    private static function hasColumnAttributes(string $entityClass): bool
    {
        $ref = new \ReflectionClass($entityClass);
        foreach ($ref->getProperties() as $prop) {
            if ($prop->getAttributes(Column::class) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hydrate multiple entities from database rows.
     *
     * @param class-string $entityClass
     * @param array<int, array<string, mixed>> $rows
     * @return object[]
     */
    public function hydrateAll(string $entityClass, array $rows): array
    {
        return array_map(fn(array $row): object => $this->hydrate($entityClass, $row), $rows,);
    }
}
