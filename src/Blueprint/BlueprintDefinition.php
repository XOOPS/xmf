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

namespace Xmf\Blueprint;

/**
 * Defines a module blueprint for code generation.
 *
 * Holds the module name, entities, and their field configurations.
 * Purely a data structure — no logic, no I/O.
 *
 * Usage:
 *   $def = new BlueprintDefinition('xmfblog');
 *   $def->addEntity('post', [
 *       ['name' => 'title', 'type' => 'TXTBOX', 'maxlength' => 255, 'required' => true],
 *       ['name' => 'body', 'type' => 'TXTAREA', 'required' => true],
 *       ['name' => 'status', 'type' => 'INT', 'default' => 0],
 *   ]);
 *
 * @tier 1 (core — pure data carrier, zero deps)
 */
final class BlueprintDefinition
{
    /** @var array<string, list<array<string, mixed>>> entity name => field definitions */
    private array $entities = [];

    /** @var array<string, list<string>> entity name => trait class names */
    private array $traits = [];

    /** @var array<string, string> entity name => custom table name override */
    private array $tableOverrides = [];

    /** @var array<string, EntityStyle> entity name => persistence style override */
    private array $styleOverrides = [];

    /** @var array<string, list<FieldPreset>> entity name => adopted column sets */
    private array $fieldPresets = [];

    /** @var array<string, list<string>> entity name => implemented interface FQCNs */
    private array $interfaces = [];

    public function __construct(
        /** Module directory name (lowercase, e.g., 'xmfblog') */
        public readonly string $moduleDirname,
        /** Module display name (e.g., 'XMF Blog') */
        public readonly string $moduleDisplayName = '',
        /** Module description */
        public readonly string $moduleDescription = '',
        /** Module version (e.g., '1.0.0') */
        public readonly string $version = '1.0.0',
        /** Default persistence style for the module's entities */
        public readonly EntityStyle $entityStyle = EntityStyle::Xoops,
    ) {
    }

    /**
     * Add an entity definition with its fields.
     *
     * The field array need not be a list — it is reindexed on the way in, so the
     * result of an array_filter() is accepted.
     *
     * @param string $entityName Entity name in lowercase (e.g., 'post', 'category')
     * @param array<array-key, array<string, mixed>> $fields Each field: name, type, default?, maxlength?, required?
     */
    public function addEntity(string $entityName, array $fields): void
    {
        // Reindex: the generators identify the primary key by position 0, so a gapped
        // array — the ordinary result of array_filter() — would otherwise leave the
        // entity with no primary key, or crash reading the missing offset.
        $this->entities[strtolower($entityName)] = array_values($fields);
    }

    /**
     * Add XMF traits for an entity.
     *
     * @param string $entityName Entity name
     * @param list<string> $traitNames Fully-qualified trait class names
     */
    public function addTraits(string $entityName, array $traitNames): void
    {
        $this->traits[strtolower($entityName)] = $traitNames;
    }

    /**
     * Override the default table name for an entity.
     */
    public function setTableName(string $entityName, string $tableName): void
    {
        $this->tableOverrides[strtolower($entityName)] = $tableName;
    }

    /**
     * Override the persistence style for a single entity.
     *
     * Without an override the entity uses the module-wide $entityStyle.
     */
    public function setEntityStyle(string $entityName, EntityStyle $style): void
    {
        $this->styleOverrides[strtolower($entityName)] = $style;
    }

    /**
     * Get all entity names.
     *
     * @return list<string>
     */
    public function getEntityNames(): array
    {
        return array_keys($this->entities);
    }

    /**
     * Adopt named column sets for an entity — SEO, audit trail, versioning.
     *
     * Their columns are appended to the declared fields, so every generator sees
     * them through getFields() and no consumer needs to know presets exist.
     *
     * @param array<array-key, FieldPreset> $presets Reindexed on the way in
     */
    public function addFieldPresets(string $entityName, array $presets): void
    {
        $this->fieldPresets[strtolower($entityName)] = array_values($presets);
    }

    /**
     * Get the column sets adopted by an entity.
     *
     * @return list<FieldPreset>
     */
    public function getFieldPresets(string $entityName): array
    {
        return $this->fieldPresets[strtolower($entityName)] ?? [];
    }

    /**
     * Declare interfaces the generated entity implements.
     *
     * The generator emits the `implements` clause and the import; the METHODS
     * have to come from somewhere, normally a trait composed with addTraits().
     * Xmf\Taxonomy\TaggableInterface, VersionAwareInterface and AuditableInterface
     * all work this way — without this, a generated entity could not participate
     * in taxonomy, versioning or audit at all, which the hand-written entities in
     * modules/xmfportal and modules/xmfblog do.
     *
     * @param array<array-key, string> $interfaces Fully-qualified interface names
     */
    public function addInterfaces(string $entityName, array $interfaces): void
    {
        $this->interfaces[strtolower($entityName)] = array_values($interfaces);
    }

    /**
     * Get the interfaces an entity implements.
     *
     * @return list<string>
     */
    public function getInterfaces(string $entityName): array
    {
        return $this->interfaces[strtolower($entityName)] ?? [];
    }

    /**
     * Get field definitions for an entity, with any adopted presets appended.
     *
     * A field the entity declares itself always wins over the preset's version of
     * the same column, so adopting CommonFields does not overwrite a bespoke
     * `title`. Presets are never applied to an entity with no declared fields:
     * position 0 is the primary key, and a preset must not supply it.
     *
     * @return list<array<string, mixed>>
     */
    public function getFields(string $entityName): array
    {
        $fields = $this->entities[strtolower($entityName)] ?? [];

        if ([] === $fields) {
            return $fields;
        }

        $claimed = [];
        foreach ($fields as $field) {
            $name = $field['name'] ?? null;
            if (is_string($name) && '' !== $name) {
                $claimed[] = strtolower($name);
            }
        }

        foreach ($this->getFieldPresets($entityName) as $preset) {
            foreach ($preset->fields() as $field) {
                $name = strtolower((string) $field['name']);
                if (in_array($name, $claimed, true)) {
                    continue;
                }

                $claimed[] = $name;
                $fields[] = $field;
            }
        }

        return $fields;
    }

    /**
     * Get trait class names for an entity.
     *
     * @return list<string>
     */
    public function getTraits(string $entityName): array
    {
        return $this->traits[strtolower($entityName)] ?? [];
    }

    /**
     * Get table name for an entity.
     *
     * Returns the override if set, otherwise null (caller should use NamingConvention).
     */
    public function getTableName(string $entityName): ?string
    {
        return $this->tableOverrides[strtolower($entityName)] ?? null;
    }

    /**
     * Get the persistence style for an entity.
     *
     * Returns the per-entity override if set, otherwise the module default.
     */
    public function getEntityStyle(string $entityName): EntityStyle
    {
        return $this->styleOverrides[strtolower($entityName)] ?? $this->entityStyle;
    }

    /**
     * Check if an entity is defined.
     */
    public function hasEntity(string $entityName): bool
    {
        return isset($this->entities[strtolower($entityName)]);
    }
}
