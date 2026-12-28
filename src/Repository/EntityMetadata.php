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
use Xmf\Attribute\Table;

/**
 * Reflection-based metadata reader for plain entity classes.
 *
 * Reads #[Column] from properties and #[Table] from classes to build
 * column↔property maps. Caches per-class via static array.
 *
 * Convention: camelCase property names map to snake_case column names.
 * Explicit #[Column('name')] overrides the convention.
 *
 * @tier extended
 */
final class EntityMetadata
{
    /**
     * @var array<class-string, self>
     */
    private static array $cache = [];
    private string $tableName;
    private string $primaryKeyColumn;
    private string $primaryKeyProperty;
    private bool $primaryKeyAutoIncrement;
/**
     * column_name => ['property' => string, 'type' => string, 'nullable' => bool]
     * @var array<string, array{property: string, type: string, nullable: bool}>
     */
    private array $columns = [];
/**
     * property_name => column_name (reverse map)
     * @var array<string, string>
     */
    private array $propertyToColumn = [];
    private function __construct()
    {
    }

    /**
     * @param class-string $entityClass
     */
    public static function for(string $entityClass): self
    {
        return self::$cache[$entityClass] ??= self::build($entityClass);
    }

    /**
     * Reset the metadata cache (for testing).
     */
    public static function resetCache(): void
    {
        self::$cache = [];
    }

    public function getTableName(): string
    {
        return $this->tableName;
    }

    /**
     * @return array<string, array{property: string, type: string, nullable: bool}>
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    public function getPrimaryKeyColumn(): string
    {
        return $this->primaryKeyColumn;
    }

    public function getPrimaryKeyProperty(): string
    {
        return $this->primaryKeyProperty;
    }

    public function isPrimaryKeyAutoIncrement(): bool
    {
        return $this->primaryKeyAutoIncrement;
    }

    /**
     * Get a column value from an entity by column name.
     */
    public function getColumnValue(object $entity, string $columnName): mixed
    {
        if (!isset($this->columns[$columnName])) {
            return null;
        }

        $prop = $this->columns[$columnName]['property'];
        $ref = new \ReflectionProperty($entity, $prop);
        return $ref->getValue($entity);
    }

    /**
     * Set a column value on an entity by column name.
     */
    public function setColumnValue(object $entity, string $columnName, mixed $value): void
    {
        if (!isset($this->columns[$columnName])) {
            return;
        }

        $prop = $this->columns[$columnName]['property'];
        $ref = new \ReflectionProperty($entity, $prop);
        $ref->setValue($entity, self::castValue($value, $this->columns[$columnName]['type'], $this->columns[$columnName]['nullable']));
    }

    /**
     * Get the column name for a property name.
     */
    public function getColumnForProperty(string $propertyName): ?string
    {
        return $this->propertyToColumn[$propertyName] ?? null;
    }

    /**
     * Check if a column name exists in the metadata.
     */
    public function hasColumn(string $columnName): bool
    {
        return isset($this->columns[$columnName]);
    }

    /**
     * Extract all column values from an entity as a column_name => value map.
     *
     * @return array<string, mixed>
     */
    public function extractRow(object $entity): array
    {
        $row = [];
        foreach ($this->columns as $col => $info) {
            $ref = new \ReflectionProperty($entity, $info['property']);
            $row[$col] = $ref->getValue($entity);
        }

        return $row;
    }

    /**
     * Create and hydrate an entity from a database row.
     *
     * Constitution III: Hydration NEVER throws, NEVER validates, NEVER corrects.
     *
     * @param class-string $entityClass
     * @param array<string, mixed> $row
     */
    public function hydrateEntity(string $entityClass, array $row): object
    {
        $ref = new \ReflectionClass($entityClass);
        $entity = $ref->newInstanceWithoutConstructor();
        foreach ($this->columns as $col => $info) {
            if (!array_key_exists($col, $row)) {
                continue;
            }

            $prop = $ref->getProperty($info['property']);
            $prop->setValue($entity, self::castValue($row[$col], $info['type'], $info['nullable']));
        }

        return $entity;
    }

    /**
     * @param class-string $entityClass
     */
    private static function build(string $entityClass): self
    {
        $meta = new self();
        $ref = new \ReflectionClass($entityClass);
// Read #[Table] attribute
        $tableAttrs = $ref->getAttributes(Table::class);
        if ($tableAttrs !== []) {
            $tableAttr = $tableAttrs[0]->newInstance();
            $meta->tableName = $tableAttr->name !== '' ? $tableAttr->name : self::toSnakeCase($ref->getShortName());
        } else {
            $meta->tableName = self::toSnakeCase($ref->getShortName());
        }

        // Read #[Column] attributes from properties
        $foundPk = false;
        foreach ($ref->getProperties() as $prop) {
            $columnAttrs = $prop->getAttributes(Column::class);
            if ($columnAttrs === []) {
                continue;
            }

            $colAttr = $columnAttrs[0]->newInstance();
            $colName = $colAttr->name !== '' ? $colAttr->name : self::toSnakeCase($prop->getName());
            $type = self::resolveType($prop);
            $meta->columns[$colName] = [
                'property' => $prop->getName(),
                'type' => $type['type'],
                'nullable' => $type['nullable'],
            ];
            $meta->propertyToColumn[$prop->getName()] = $colName;
            if ($colAttr->primaryKey) {
                $meta->primaryKeyColumn = $colName;
                $meta->primaryKeyProperty = $prop->getName();
                $meta->primaryKeyAutoIncrement = $colAttr->autoIncrement;
                $foundPk = true;
            }
        }

        if (!$foundPk) {
            throw new \LogicException(sprintf('Entity class %s has no #[Column(primaryKey: true)] property.', $entityClass,));
        }

        return $meta;
    }

    /**
     * Convert camelCase to snake_case.
     */
    private static function toSnakeCase(string $input): string
    {
        return strtolower((string) preg_replace('/[A-Z]/', '_$0', lcfirst($input)));
    }

    /**
     * @return array{type: string, nullable: bool}
     */
    private static function resolveType(\ReflectionProperty $prop): array
    {
        $type = $prop->getType();
        if ($type instanceof \ReflectionNamedType) {
            return [
                'type' => $type->getName(),
                'nullable' => $type->allowsNull(),
            ];
        }

        if ($type instanceof \ReflectionUnionType) {
            $nullable = false;
            $typeName = 'string';
            foreach ($type->getTypes() as $t) {
                if ($t instanceof \ReflectionNamedType) {
                    if ($t->getName() === 'null') {
                            $nullable = true;
                    } else {
                                $typeName = $t->getName();
                    }
                }
            }

            return ['type' => $typeName, 'nullable' => $nullable];
        }

        return ['type' => 'string', 'nullable' => false];
    }

    /**
     * Cast a database value to the property type.
     */
    private static function castValue(mixed $value, string $type, bool $nullable): mixed
    {
        if ($value === null && $nullable) {
            return null;
        }

        return match ($type) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => (bool) $value,
            'string' => (string) $value,
            default => $value,
        };
    }
}
