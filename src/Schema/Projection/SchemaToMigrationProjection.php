<?php

declare(strict_types=1);

namespace Xmf\Schema\Projection;

use Xmf\Schema\FieldDefinition;
use Xmf\Schema\SchemaDefinition;

final class SchemaToMigrationProjection
{
    /** @return array<string, mixed> */
    public function project(SchemaDefinition $schema): array
    {
        return [
            'schema' => $schema->name,
            'version' => $schema->version->value,
            'table' => $schema->table,
            'columns' => array_map(static fn(FieldDefinition $field): array => [
                'name' => $field->columnName(),
                'type' => $field->type->value,
                'nullable' => $field->nullable,
                'length' => $field->maximumLength,
                'default' => $field->default,
            ], $schema->fields),
            'indexes' => array_map(static fn($index): array => [
                'name' => $index->name,
                'columns' => array_map(
                    static fn(string $field): string => $schema->field($field)->columnName(),
                    $index->fields,
                ),
                'unique' => $index->unique,
            ], $schema->indexes),
            'relations' => array_map(static fn($relation): array => [
                'name' => $relation->name,
                'column' => $schema->field($relation->localField)->columnName(),
                'targetSchema' => $relation->targetSchema,
                'targetField' => $relation->targetField,
                'onDelete' => $relation->onDelete,
            ], $schema->relations),
        ];
    }
}
