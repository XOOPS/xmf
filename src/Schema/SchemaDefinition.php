<?php

declare(strict_types=1);

namespace Xmf\Schema;

final readonly class SchemaDefinition
{
    /**
     * @param list<FieldDefinition> $fields
     * @param list<RelationDefinition> $relations
     * @param list<IndexDefinition> $indexes
     */
    public function __construct(
        public string $name,
        public SchemaVersion $version,
        public string $table,
        public array $fields,
        public array $relations = [],
        public array $indexes = [],
    ) {
        if ($fields === []) {
            throw new \InvalidArgumentException('A schema requires at least one field.');
        }
        $byName = [];
        foreach ($fields as $field) {
            if (isset($byName[$field->name])) {
                throw new \LogicException("Duplicate schema field '{$field->name}'.");
            }
            $byName[$field->name] = true;
        }
        foreach ($indexes as $index) {
            foreach ($index->fields as $field) {
                if (!isset($byName[$field])) {
                    throw new \LogicException("Index '{$index->name}' references unknown field '{$field}'.");
                }
            }
        }
        foreach ($relations as $relation) {
            if (!isset($byName[$relation->localField])) {
                throw new \LogicException("Relation '{$relation->name}' references unknown local field '{$relation->localField}'.");
            }
        }
    }

    public function field(string $name): FieldDefinition
    {
        foreach ($this->fields as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        throw new \OutOfBoundsException("Schema field '{$name}' does not exist.");
    }
}
