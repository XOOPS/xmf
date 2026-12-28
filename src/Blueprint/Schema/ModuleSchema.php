<?php

declare(strict_types=1);

namespace Xmf\Blueprint\Schema;

use Xmf\Blueprint\BlueprintDefinition;

/**
 * ModuleSchema — fluent, type-safe builder for XOOPS module blueprints.
 *
 * Wraps BlueprintDefinition with a richer API that:
 *   - Uses FieldDefinition (DataType enum cases) instead of string literals
 *   - Supports relation() in v1 (adding later would be a breaking change)
 *   - Validates field and entity names at build time
 *   - Flattens to a BlueprintDefinition via toDefinition()
 *
 * Usage:
 *
 *   $def = ModuleSchema::for('xmfblog', 'XMF Blog')
 *       ->entity('post')
 *           ->field(FieldDefinition::string('title')->required()->maxLength(255))
 *           ->field(FieldDefinition::text('body')->required())
 *           ->field(FieldDefinition::enum('status')->default('draft'))
 *           ->relation(RelationDefinition::hasMany('comment', 'post_id'))
 *       ->end()
 *       ->entity('comment')
 *           ->field(FieldDefinition::string('body')->required())
 *           ->field(FieldDefinition::integer('post_id')->required())
 *           ->relation(RelationDefinition::belongsTo('post', 'post_id'))
 *       ->end()
 *       ->toDefinition();
 *
 *   // Pass to Blueprint for code generation:
 *   $files = (new Blueprint())->generate($def);
 *
 * @tier blueprint
 */
final class ModuleSchema
{
    /** @var array<string, EntitySchema> entity name => builder */
    private array $entities = [];

    /** @var list<string> Permission names registered for this module */
    private array $permissions = [];

    private function __construct(
        private readonly string $moduleDirname,
        private readonly string $moduleDisplayName = '',
        private readonly string $moduleDescription = '',
        private readonly string $version = '1.0.0',
    ) {}

    // =========================================================================
    // Entry Point
    // =========================================================================

    /**
     * Start a module schema definition.
     *
     * @param string $moduleDirname      Lowercase module directory name (e.g., 'xmfblog')
     * @param string $moduleDisplayName  Human-readable name (e.g., 'XMF Blog')
     * @param string $moduleDescription  Optional one-line description
     * @param string $version            Semantic version string (default '1.0.0')
     */
    public static function for(
        string $moduleDirname,
        string $moduleDisplayName = '',
        string $moduleDescription = '',
        string $version = '1.0.0',
    ): self {
        return new self($moduleDirname, $moduleDisplayName, $moduleDescription, $version);
    }

    // =========================================================================
    // Entity Builder
    // =========================================================================

    /**
     * Begin defining an entity.
     *
     * Returns an EntitySchema whose end() method returns this ModuleSchema.
     * Calling entity() a second time with the same name appends to the existing
     * entity rather than replacing it (allows splitting large entity definitions).
     */
    public function entity(string $entityName): EntitySchema
    {
        $key = strtolower($entityName);

        if (!isset($this->entities[$key])) {
            $this->entities[$key] = new EntitySchema($entityName, $this);
        }

        return $this->entities[$key];
    }

    // =========================================================================
    // Permission Builder
    // =========================================================================

    /**
     * Register a module-level permission name.
     *
     * Permissions are stored in the definition and can be used by the admin
     * generator to produce group-permission management screens.
     *
     * @param string $permissionName e.g. 'post_edit', 'comment_delete'
     */
    public function permission(string $permissionName): self
    {
        $this->permissions[] = $permissionName;
        return $this;
    }

    /**
     * Register multiple permission names at once.
     *
     * @param list<string> $permissionNames
     */
    public function permissions(array $permissionNames): self
    {
        foreach ($permissionNames as $name) {
            $this->permissions[] = $name;
        }
        return $this;
    }

    // =========================================================================
    // Output
    // =========================================================================

    /**
     * Flatten this schema into a BlueprintDefinition for code generation.
     *
     * Field types are stored as DataType enum cases (not legacy string literals).
     * The Blueprint generator reads DataType cases directly.
     *
     * Relations are stored under a 'relations' key in each entity's field list
     * as an array of RelationDefinition::toArray() results.  The generator
     * is responsible for consuming them.
     */
    public function toDefinition(): BlueprintDefinition
    {
        $def = new BlueprintDefinition(
            $this->moduleDirname,
            $this->moduleDisplayName,
            $this->moduleDescription,
            $this->version,
        );

        foreach ($this->entities as $entityName => $entitySchema) {
            // Collect field arrays (with DataType enum cases as 'type')
            $fields = array_map(
                fn(FieldDefinition $f) => $f->toArray(),
                $entitySchema->getFields()
            );

            // Append relations as a special '_relations' meta-field
            $relations = array_map(
                fn(RelationDefinition $r) => $r->toArray(),
                $entitySchema->getRelations()
            );

            if (!empty($relations)) {
                $fields[] = ['_relations' => $relations];
            }

            $def->addEntity($entityName, $fields);

            if ($entitySchema->getTableOverride() !== null) {
                $def->setTableName($entityName, $entitySchema->getTableOverride());
            }

            if (!empty($entitySchema->getTraits())) {
                $def->addTraits($entityName, $entitySchema->getTraits());
            }
        }

        // Store permissions as module-level metadata (addEntity with special name)
        if (!empty($this->permissions)) {
            $def->addEntity('_permissions', [
                ['permissions' => $this->permissions],
            ]);
        }

        return $def;
    }

    // =========================================================================
    // Introspection
    // =========================================================================

    public function getModuleDirname(): string      { return $this->moduleDirname; }
    public function getModuleDisplayName(): string  { return $this->moduleDisplayName; }
    public function getVersion(): string            { return $this->version; }

    /** @return list<string> */
    public function getEntityNames(): array
    {
        return array_keys($this->entities);
    }

    /** @return list<string> */
    public function getPermissions(): array
    {
        return $this->permissions;
    }
}
