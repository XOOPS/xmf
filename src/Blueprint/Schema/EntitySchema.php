<?php

declare(strict_types=1);

namespace Xmf\Blueprint\Schema;

/**
 * EntitySchema — fluent builder for a single entity within a ModuleSchema.
 *
 * Returned by ModuleSchema::entity(). Call end() to return to the parent
 * ModuleSchema and continue defining additional entities.
 *
 * Usage:
 *   $schema->entity('post')
 *       ->field(FieldDefinition::string('title')->required()->maxLength(255))
 *       ->field(FieldDefinition::text('body'))
 *       ->relation(RelationDefinition::hasMany('comment', 'post_id'))
 *   ->end()
 *
 * @tier blueprint
 */
final class EntitySchema
{
    /** @var list<FieldDefinition> */
    private array $fields = [];

    /** @var list<RelationDefinition> */
    private array $relations = [];

    private ?string $tableOverride = null;

    /** @var list<string> Fully-qualified trait class names */
    private array $traits = [];

    public function __construct(
        public readonly string $entityName,
        private readonly ModuleSchema $parent,
    ) {}

    // =========================================================================
    // Field Builder
    // =========================================================================

    public function field(FieldDefinition $field): self
    {
        $this->fields[] = $field;
        return $this;
    }

    // =========================================================================
    // Relation Builder
    // =========================================================================

    public function relation(RelationDefinition $relation): self
    {
        $this->relations[] = $relation;
        return $this;
    }

    // =========================================================================
    // Modifiers
    // =========================================================================

    public function table(string $tableName): self
    {
        $this->tableOverride = $tableName;
        return $this;
    }

    /**
     * @param list<string> $traitClassNames Fully-qualified trait names
     */
    public function traits(array $traitClassNames): self
    {
        $this->traits = $traitClassNames;
        return $this;
    }

    public function useTrait(string $traitClassName): self
    {
        $this->traits[] = $traitClassName;
        return $this;
    }

    // =========================================================================
    // Navigation
    // =========================================================================

    /**
     * Return to the parent ModuleSchema to define the next entity.
     */
    public function end(): ModuleSchema
    {
        return $this->parent;
    }

    // =========================================================================
    // Internal Accessors (used by ModuleSchema::toDefinition)
    // =========================================================================

    /** @return list<FieldDefinition> */
    public function getFields(): array
    {
        return $this->fields;
    }

    /** @return list<RelationDefinition> */
    public function getRelations(): array
    {
        return $this->relations;
    }

    public function getTableOverride(): ?string
    {
        return $this->tableOverride;
    }

    /** @return list<string> */
    public function getTraits(): array
    {
        return $this->traits;
    }
}
