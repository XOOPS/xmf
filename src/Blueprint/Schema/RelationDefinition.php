<?php

declare(strict_types=1);

namespace Xmf\Blueprint\Schema;

/**
 * RelationDefinition — describes a relationship between two entities.
 *
 * Relations are included in the first release of ModuleSchema because
 * adding them later would be a breaking schema API change.  They inform
 * code generation (foreign key columns, join helpers, eager-load hints)
 * and documentation.
 *
 * Supported cardinalities:
 *   hasOne      — this entity owns one of the related entity
 *   hasMany     — this entity owns many of the related entity
 *   belongsTo   — this entity references one of the related entity via a FK
 *   manyToMany  — pivot table relationship
 *
 * @tier blueprint
 */
final class RelationDefinition
{
    private function __construct(
        public readonly string $type,
        public readonly string $relatedEntity,
        public readonly string $foreignKey,
        public readonly string $localKey = 'id',
        public readonly ?string $pivotTable = null,
        public readonly bool $nullable = true,
        public readonly bool $cascadeDelete = false,
    ) {}

    // =========================================================================
    // Factory Methods
    // =========================================================================

    /**
     * This entity has exactly one of the related entity.
     *
     * e.g. User hasOne Profile (profile.user_id → users.id)
     *
     * @param string $relatedEntity Related entity name (lowercase, e.g. 'profile')
     * @param string $foreignKey    FK column on the related table (e.g. 'user_id')
     * @param string $localKey      PK on this table (default 'id')
     */
    public static function hasOne(
        string $relatedEntity,
        string $foreignKey,
        string $localKey = 'id',
    ): self {
        return new self('hasOne', $relatedEntity, $foreignKey, $localKey);
    }

    /**
     * This entity has many of the related entity.
     *
     * e.g. Post hasMany Comment (comments.post_id → posts.id)
     */
    public static function hasMany(
        string $relatedEntity,
        string $foreignKey,
        string $localKey = 'id',
    ): self {
        return new self('hasMany', $relatedEntity, $foreignKey, $localKey);
    }

    /**
     * This entity belongs to one of the related entity via a FK on this table.
     *
     * e.g. Comment belongsTo Post (comments.post_id → posts.id)
     *
     * @param string $foreignKey FK column on this entity's table (e.g. 'post_id')
     */
    public static function belongsTo(
        string $relatedEntity,
        string $foreignKey,
        string $localKey = 'id',
    ): self {
        return new self('belongsTo', $relatedEntity, $foreignKey, $localKey);
    }

    /**
     * Many-to-many via a pivot table.
     *
     * @param string $relatedEntity Related entity name
     * @param string $pivotTable    Pivot/junction table name
     * @param string $foreignKey    FK on the pivot pointing to this entity
     * @param string $localKey      PK of this entity (default 'id')
     */
    public static function manyToMany(
        string $relatedEntity,
        string $pivotTable,
        string $foreignKey,
        string $localKey = 'id',
    ): self {
        return new self('manyToMany', $relatedEntity, $foreignKey, $localKey, $pivotTable);
    }

    // =========================================================================
    // Fluent Modifiers
    // =========================================================================

    public function nullable(bool $flag = true): self
    {
        return new self(
            $this->type, $this->relatedEntity, $this->foreignKey,
            $this->localKey, $this->pivotTable, $flag, $this->cascadeDelete,
        );
    }

    public function cascadeDelete(bool $flag = true): self
    {
        return new self(
            $this->type, $this->relatedEntity, $this->foreignKey,
            $this->localKey, $this->pivotTable, $this->nullable, $flag,
        );
    }

    // =========================================================================
    // Output
    // =========================================================================

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $arr = [
            'type'           => $this->type,
            'relatedEntity'  => $this->relatedEntity,
            'foreignKey'     => $this->foreignKey,
            'localKey'       => $this->localKey,
            'nullable'       => $this->nullable,
            'cascadeDelete'  => $this->cascadeDelete,
        ];

        if ($this->pivotTable !== null) {
            $arr['pivotTable'] = $this->pivotTable;
        }

        return $arr;
    }
}
