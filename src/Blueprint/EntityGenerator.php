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

use Xmf\Convention\NamingConvention;
use Xmf\Enum\DataType;

/**
 * Generates entity class, handler class, and SQL migration from a BlueprintDefinition.
 *
 * Uses NamingConvention to derive class names, table names, and namespaces.
 * Outputs pure strings — caller decides where to write them.
 *
 * Usage:
 *   $gen = new EntityGenerator(new TemplateEngine());
 *   $entity = $gen->generateEntity($definition, 'post', $naming);
 *   $handler = $gen->generateHandler($definition, 'post', $naming);
 *   $sql = $gen->generateSql($definition, 'post', $naming);
 *
 * @tier 2 (extended — uses NamingConvention)
 */
final class EntityGenerator
{
    /**
     * Traits that only compose onto a \XoopsObject subclass.
     *
     * These reach for XoopsObject internals — parent::setVar(), $this->vars —
     * which reflection cannot detect the way it detects an abstract method.
     * Traits declaring an abstract initVar-style hook are caught automatically
     * by assertTraitFits() and do not need listing here.
     *
     * @var list<string>
     */
    private const XOOPS_ONLY_TRAITS = [
        'Xmf\\Object\\ChangeTrackingTrait',
        'Xmf\\Object\\XmfObjectTrait',
    ];

    /** The trait every attribute entity composes; anything redeclaring its methods conflicts. */
    private const ENTITY_BRIDGE_TRAIT = 'Xmf\\Repository\\EntityBridge';

    public function __construct(
        private readonly TemplateEngine $engine,
    ) {
    }

    /**
     * Generate the entity class in the style the definition selects.
     *
     * @return string PHP source code
     */
    public function generateEntity(
        BlueprintDefinition $definition,
        string $entityName,
        NamingConvention $naming,
    ): string {
        return match ($definition->getEntityStyle($entityName)) {
            EntityStyle::Attribute => $this->generateAttributeEntity($definition, $entityName, $naming),
            EntityStyle::Xoops => $this->generateXoopsEntity($definition, $entityName, $naming),
        };
    }

    /**
     * Generate a legacy entity class (XoopsObject subclass with initVar calls).
     *
     * @return string PHP source code
     */
    public function generateXoopsEntity(
        BlueprintDefinition $definition,
        string $entityName,
        NamingConvention $naming,
    ): string {
        $fields = $definition->getFields($entityName);
        $className = $naming->className($entityName);
        $namespace = $naming->namespace;

        foreach ($definition->getTraits($entityName) as $trait) {
            $this->assertTraitFits($this->qualifyTrait($trait), $className, EntityStyle::Xoops);
        }

        [$traitImports, $traitUseLines] = $this->buildTraitLines(
            $definition->getTraits($entityName),
            ['Xmf\\Object\\ChangeTrackingTrait'],
        );

        $initVarLines = $this->buildInitVarLines($fields);

        $primaryKey = $this->extractFieldName($fields, 0) ?? ($entityName . '_id');

        return $this->engine->render(
            $this->entityTemplate(),
            [
                'namespace' => $namespace,
                'traitImports' => $traitImports,
                'className' => $className,
                'traitUseLines' => $traitUseLines,
                'initVarLines' => $initVarLines,
                'primaryKey' => $primaryKey,
            ],
        );
    }

    /**
     * Generate an attribute entity — a plain class with #[Table] / #[Column].
     *
     * This is the shape Xmf\Repository\EntityMetadata reflects over, so the
     * output is loadable by EntityRepository without any hand-finishing.
     * Pair it with generateRepository(); a XoopsPersistableObjectHandler
     * cannot persist it.
     *
     * @return string PHP source code
     */
    public function generateAttributeEntity(
        BlueprintDefinition $definition,
        string $entityName,
        NamingConvention $naming,
    ): string {
        $fields = $definition->getFields($entityName);
        $className = $naming->className($entityName);
        $tableName = $this->resolveTableName($definition, $entityName, $naming);

        $imports = [
            'Xmf\\Attribute\\Column',
            'Xmf\\Attribute\\Table',
            'Xmf\\Repository\\EntityBridge',
        ];

        $traitUseLines = '';
        $shortNames = [];
        foreach ($definition->getTraits($entityName) as $trait) {
            $fqcn = $this->qualifyTrait($trait);
            $this->assertTraitFits($fqcn, $className, EntityStyle::Attribute);
            if (in_array($fqcn, $imports, true)) {
                continue;
            }

            // Two traits with the same short name from different namespaces would
            // emit two `use` statements claiming one alias, which is a fatal.
            $short = $this->shortClassName($fqcn);
            if (isset($shortNames[$short])) {
                throw new \LogicException(sprintf(
                    'Entity %s composes both %s and %s. They share the short name %s, so the '
                    . 'generated imports would collide — PHP cannot bind one alias to two traits.',
                    $className,
                    $shortNames[$short],
                    $fqcn,
                    $short,
                ));
            }
            $shortNames[$short] = $fqcn;

            $imports[] = $fqcn;
            $traitUseLines .= '    use ' . $short . ";\n";
        }

        // Interfaces the entity declares. Their methods must come from a composed
        // trait — the generator emits the contract, not an implementation.
        $interfaceNames = [];
        foreach ($definition->getInterfaces($entityName) as $interface) {
            $fqcn = ltrim($interface, '\\');
            $short = $this->shortClassName($fqcn);

            if (isset($shortNames[$short])) {
                throw new \LogicException(sprintf(
                    'Entity %s composes both %s and %s. They share the short name %s, so the '
                    . 'generated imports would collide — PHP cannot bind one alias to two symbols.',
                    $className,
                    $shortNames[$short],
                    $fqcn,
                    $short,
                ));
            }
            $shortNames[$short] = $fqcn;

            $imports[] = $fqcn;
            $interfaceNames[] = $short;
        }

        sort($imports);
        $importLines = '';
        foreach ($imports as $import) {
            $importLines .= "use {$import};\n";
        }

        return $this->engine->render(
            $this->attributeEntityTemplate(),
            [
                'namespace' => $naming->namespace,
                'importLines' => $importLines,
                'tableName' => $this->phpString($tableName),
                'className' => $className,
                'implementsClause' => [] === $interfaceNames ? '' : ' implements ' . implode(', ', $interfaceNames),
                'traitUseLines' => $traitUseLines,
                'propertyLines' => $this->buildPropertyLines($fields, $className),
            ],
        );
    }

    /**
     * Generate the repository for an attribute entity.
     *
     * @return string PHP source code
     */
    public function generateRepository(
        BlueprintDefinition $definition,
        string $entityName,
        NamingConvention $naming,
    ): string {
        return $this->engine->render(
            $this->repositoryTemplate(),
            [
                'namespace' => $naming->namespace,
                'className' => $naming->className($entityName),
            ],
        );
    }

    /**
     * Generate handler class (XoopsPersistableObjectHandler subclass).
     *
     * @return string PHP source code
     */
    public function generateHandler(
        BlueprintDefinition $definition,
        string $entityName,
        NamingConvention $naming,
    ): string {
        $className = $naming->className($entityName);
        $namespace = $naming->namespace;
        $tableName = $this->resolveTableName($definition, $entityName, $naming);
        $fields = $definition->getFields($entityName);

        $primaryKey = $this->extractFieldName($fields, 0) ?? ($entityName . '_id');

        // Find a name field for the identifier column
        $nameField = 'title';
        foreach ($fields as $field) {
            $name = $this->fieldStr($field, 'name');
            if (in_array($name, ['title', 'name', 'label'], true)) {
                $nameField = $name;
                break;
            }
        }

        return $this->engine->render(
            $this->handlerTemplate(),
            [
                'namespace' => $namespace,
                'className' => $className,
                'tableName' => $tableName,
                'primaryKey' => $primaryKey,
                'nameField' => $nameField,
            ],
        );
    }

    /**
     * Generate CREATE TABLE SQL.
     *
     * @return string SQL DDL
     */
    public function generateSql(
        BlueprintDefinition $definition,
        string $entityName,
        NamingConvention $naming,
    ): string {
        $fields = $definition->getFields($entityName);
        $tableName = $this->resolveTableName($definition, $entityName, $naming);

        $columns = [];
        $primaryKey = null;

        foreach ($fields as $i => $field) {
            $name = $this->fieldStr($field, 'name');
            $sqlType = $this->sqlTypeFor($this->resolveDataType($field['type'] ?? null));

            // Handle maxlength for varchar
            if (isset($field['maxlength']) && is_numeric($field['maxlength']) && str_starts_with($sqlType, 'varchar')) {
                $sqlType = 'varchar(' . (int) $field['maxlength'] . ')';
            }

            $default = $field['default'] ?? null;
            $notNull = ' NOT NULL';
            $defaultSql = '';

            if ($i === 0) {
                // First field is primary key
                $primaryKey = $name;
                $columns[] = "  `{$name}` int(11) unsigned NOT NULL AUTO_INCREMENT";
                continue;
            }

            // MySQL rejects a literal DEFAULT on TEXT/BLOB/JSON with error 1101,
            // so a TXTAREA column carrying one makes the whole install SQL fail.
            $acceptsDefault = !in_array($sqlType, ['text', 'blob', 'json'], true);

            if ($default !== null && $acceptsDefault) {
                if (is_int($default) || is_float($default)) {
                    $defaultSql = " DEFAULT {$default}";
                } elseif (is_string($default)) {
                    // Backslash is an escape character inside a MySQL string literal,
                    // so a Windows path default like C:\new\test arrived as C:<LF>ew<TAB>est.
                    $escaped = str_replace(['\\', "'"], ['\\\\', "''"], $default);
                    $defaultSql = " DEFAULT '{$escaped}'";
                }
            }

            $columns[] = "  `{$name}` {$sqlType}{$notNull}{$defaultSql}";
        }

        if ($primaryKey !== null) {
            $columns[] = "  PRIMARY KEY (`{$primaryKey}`)";
        }

        $columnsSql = implode(",\n", $columns);

        return "CREATE TABLE `{$tableName}` (\n{$columnsSql}\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n";
    }

    /**
     * Build initVar() lines from field definitions.
     *
     * @param list<array<string, mixed>> $fields
     */
    private function buildInitVarLines(array $fields): string
    {
        $lines = [];
        foreach ($fields as $field) {
            $name = $this->fieldStr($field, 'name');
            $dataType = $this->resolveDataType($field['type'] ?? null);
            $dtype = $this->xoopsDtypeConstant($dataType);

            $default = $field['default'] ?? null;
            if ($default === null) {
                $defaultStr = 'string' === $this->phpTypeFor($dataType) ? "''" : '0';
            } elseif (is_int($default) || is_float($default)) {
                $defaultStr = (string) $default;
            } elseif (is_bool($default)) {
                $defaultStr = $default ? '1' : '0';
            } else {
                $defaultStr = $this->phpString(is_string($default) ? $default : '');
            }

            $maxlength = '';
            if (isset($field['maxlength']) && is_numeric($field['maxlength'])) {
                $maxlength = ', ' . (int) $field['maxlength'];
            }

            $lines[] = "        \$this->initVar('{$name}', {$dtype}, {$defaultStr}{$maxlength});";
        }

        return implode("\n", $lines);
    }

    /**
     * Build #[Column] annotated property declarations for an attribute entity.
     *
     * Field 0 is the primary key — the same convention generateSql() uses when
     * it emits AUTO_INCREMENT — and is exposed as an $id property with a private
     * setter, matching the entities in modules/xmfportal and modules/xmfblog.
     * Every other column keeps its own name, camel-cased.
     *
     * @param list<array<string, mixed>> $fields
     */
    private function buildPropertyLines(array $fields, string $className): string
    {
        if ([] === $fields || '' === $this->fieldStr($fields[0], 'name')) {
            throw new \LogicException(sprintf(
                'Attribute entity %s needs a named first field to use as its primary key. '
                . 'Declare an explicit id column first — EntityMetadata rejects an entity '
                . 'with no #[Column(primaryKey: true)].',
                $className,
            ));
        }

        $blocks = [];
        // Seed with the names EntityBridge occupies: PHP rejects a class property
        // that conflicts with one a composed trait declares, and the failure is at
        // class load, not lint. Empty today — this keeps it true if that changes.
        $used = $this->bridgePropertyNames();
        $columns = [];
        $primaryProperty = $this->primaryPropertyName($fields);

        foreach ($fields as $i => $field) {
            $column = $this->fieldStr($field, 'name');
            if ($column === '') {
                throw new \LogicException(sprintf(
                    'Attribute entity %s declares a field with no name at position %d. Skipping it '
                    . 'would drop the property while generateSql() still emits an empty column '
                    . 'identifier, leaving the class and the table out of step.',
                    $className,
                    $i,
                ));
            }

            // MySQL identifiers are case-insensitive, so 'Title' and 'title' are one
            // column: the DDL would fail on the duplicate and the entity would carry
            // two properties for it.
            if (in_array(strtolower($column), $columns, true)) {
                throw new \LogicException(sprintf(
                    'Attribute entity %s declares the column %s more than once (names differing only '
                    . 'by case are the same column). EntityMetadata keys its map by column name, so '
                    . 'the duplicate would silently shadow the first property and persist only the last.',
                    $className,
                    $column,
                ));
            }
            $this->assertValidIdentifier($column, sprintf('Column name %s on entity %s', $column, $className));
            $columns[] = strtolower($column);

            $isPrimary = 0 === $i;
            $property = $this->uniquePropertyName(
                $isPrimary ? $primaryProperty : $this->toPropertyName($column),
                $used,
            );
            $used[] = $property;

            // generateSql() emits the key unconditionally as `int(11) unsigned
            // AUTO_INCREMENT`, so the property must be int whatever was declared.
            // As a string it defaulted to '', isNew() reported false, and save()
            // took the UPDATE path — the row was never inserted.
            $type = $isPrimary
                ? 'int'
                : $this->phpTypeFor($this->resolveDataType($field['type'] ?? null));

            $attribute = $isPrimary
                ? sprintf('    #[Column(%s, primaryKey: true, autoIncrement: true)]', $this->phpString($column))
                : sprintf('    #[Column(%s)]', $this->phpString($column));

            $blocks[] = $attribute . "\n" . sprintf(
                '    %s %s $%s = %s;',
                $isPrimary ? 'public private(set)' : 'public',
                $type,
                $property,
                $this->phpDefaultFor($field, $type),
            );
        }

        return implode("\n\n", $blocks);
    }

    /**
     * Property names EntityBridge already declares, which a generated entity must avoid.
     *
     * @return list<string>
     */
    private function bridgePropertyNames(): array
    {
        if (!trait_exists(self::ENTITY_BRIDGE_TRAIT)) {
            return [];
        }

        $names = [];
        foreach ((new \ReflectionClass(self::ENTITY_BRIDGE_TRAIT))->getProperties() as $property) {
            $names[] = $property->getName();
        }

        return $names;
    }

    /**
     * The property name for the primary key.
     *
     * Normally 'id', matching the entities in modules/xmfportal. But when another
     * column already claims that name — a table with both `recipe_id` and `id` —
     * $id would silently hold `recipe_id` while the real `id` column landed on
     * $id2. In that case the key keeps its own column's name instead.
     *
     * @param list<array<string, mixed>> $fields
     */
    private function primaryPropertyName(array $fields): string
    {
        foreach ($fields as $i => $field) {
            if (0 === $i) {
                continue;
            }

            if ('id' === $this->toPropertyName($this->fieldStr($field, 'name'))) {
                return $this->toPropertyName($this->fieldStr($fields[0], 'name'));
            }
        }

        return 'id';
    }

    /**
     * Convert a column name to a camelCase property name.
     *
     * Returns '' when the column yields no usable identifier; the caller
     * substitutes a generated name.
     */
    private function toPropertyName(string $column): string
    {
        $parts = preg_split('/[^A-Za-z0-9]+/', $column, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($parts) || [] === $parts) {
            return '';
        }

        $name = '';
        foreach ($parts as $index => $part) {
            $part = strtolower($part);
            $name .= 0 === $index ? $part : ucfirst($part);
        }

        // A PHP identifier cannot start with a digit.
        return preg_match('/^[A-Za-z_]/', $name) ? $name : 'field' . $name;
    }

    /**
     * Resolve a property name that does not collide with one already emitted.
     *
     * @param list<string> $used
     */
    private function uniquePropertyName(string $candidate, array $used): string
    {
        $base = '' === $candidate ? 'field' : $candidate;
        $property = $base;
        $suffix = 2;

        while (in_array($property, $used, true)) {
            $property = $base . $suffix;
            ++$suffix;
        }

        return $property;
    }

    /**
     * Resolve the table name for an entity.
     *
     * An empty override falls back to the convention rather than through: an
     * empty #[Table('')] makes EntityMetadata derive the name from the class,
     * which would silently disagree with the table generateSql() creates.
     */
    private function resolveTableName(
        BlueprintDefinition $definition,
        string $entityName,
        NamingConvention $naming,
    ): string {
        $override = $definition->getTableName($entityName);
        $table = null === $override || '' === $override
            ? $naming->tableName($entityName)
            : $override;

        $this->assertValidIdentifier($table, sprintf('Table name %s', $table));

        return $table;
    }

    /**
     * Reject anything that is not a bare SQL/PHP identifier.
     *
     * Table and column names are interpolated into DDL, into a #[Table]/#[Column]
     * attribute and into the generated admin controller. Escaping each site
     * separately is how one of them gets missed — a quote in a table name made the
     * generated handler unparsable, and a name containing a backtick reached the
     * DDL intact. Nothing outside this character class has a legitimate use here.
     *
     * @throws \LogicException if the identifier is not usable
     */
    private function assertValidIdentifier(string $value, string $context): void
    {
        if (1 !== preg_match('/^[A-Za-z_][A-Za-z0-9_$]*$/', $value)) {
            throw new \LogicException(sprintf(
                '%s is not a valid identifier. Use letters, digits, underscore and $, '
                . 'starting with a letter or underscore — the value is interpolated into DDL, '
                . 'into PHP attributes and into the generated admin page.',
                $context,
            ));
        }
    }

    /**
     * Resolve a field's declared type to a DataType case.
     *
     * BlueprintDefinition::addEntity() accepts either a legacy dtype string
     * ('TXTBOX') or a DataType case — Schema\FieldDefinition::toArray() emits the
     * latter. Reading the raw value as a string silently downgraded every
     * DataType-declared field to TXTBOX, so an INT primary key was generated as
     * a string property while the DDL said AUTO_INCREMENT.
     */
    private function resolveDataType(mixed $rawType): DataType
    {
        if ($rawType instanceof DataType) {
            return $rawType;
        }

        return match (strtoupper(is_scalar($rawType) ? (string) $rawType : '')) {
            'TXTAREA' => DataType::TxtArea,
            'SOURCE' => DataType::Source,
            'OTHER' => DataType::Other,
            'ARRAY' => DataType::ArrayType,
            'INT', 'INTEGER' => DataType::Integer,
            'STIME' => DataType::ShortTime,
            'MTIME' => DataType::MediumTime,
            'LTIME' => DataType::LongTime,
            'FLOAT' => DataType::Float,
            'DECIMAL' => DataType::Decimal,
            'MONEY' => DataType::Money,
            'EMAIL' => DataType::Email,
            'URL' => DataType::Url,
            'JSON' => DataType::Json,
            'IMAGE' => DataType::Image,
            'FILE' => DataType::File,
            'ENUM' => DataType::Enum,
            'DATE' => DataType::Date,
            'DATETIME' => DataType::DateTime,
            'BOOL', 'BOOLEAN' => DataType::Boolean,
            default => DataType::TxtBox,
        };
    }

    /**
     * The PHP property type for an attribute entity column.
     *
     * Narrowed to what EntityMetadata::castValue() handles — 'array' and 'void'
     * have no scalar column representation, and a typed array property would
     * TypeError on hydration from a text column.
     */
    private function phpTypeFor(DataType $type): string
    {
        $phpType = $type->phpType();

        return match ($phpType) {
            'int', 'float' => $phpType,
            default => 'string',
        };
    }

    /**
     * The XOOPS dtype constant name for an initVar() call.
     */
    private function xoopsDtypeConstant(DataType $type): string
    {
        return match ($type) {
            DataType::Integer, DataType::Boolean => 'XOBJ_DTYPE_INT',
            DataType::TxtArea => 'XOBJ_DTYPE_TXTAREA',
            DataType::Email => 'XOBJ_DTYPE_EMAIL',
            DataType::Url, DataType::UrlLink => 'XOBJ_DTYPE_URL',
            DataType::ArrayType, DataType::SimpleArray => 'XOBJ_DTYPE_ARRAY',
            DataType::Other => 'XOBJ_DTYPE_OTHER',
            DataType::Source => 'XOBJ_DTYPE_SOURCE',
            DataType::ShortTime => 'XOBJ_DTYPE_STIME',
            DataType::MediumTime, DataType::DateTime, DataType::TimeOnly => 'XOBJ_DTYPE_MTIME',
            DataType::LongTime => 'XOBJ_DTYPE_LTIME',
            DataType::Float, DataType::Decimal, DataType::Money, DataType::Currency => 'XOBJ_DTYPE_FLOAT',
            DataType::Enum => 'XOBJ_DTYPE_ENUM',
            default => 'XOBJ_DTYPE_TXTBOX',
        };
    }

    /**
     * The MySQL column type for a field.
     */
    private function sqlTypeFor(DataType $type): string
    {
        return match ($type) {
            DataType::Integer => 'int(11)',
            DataType::Boolean => 'tinyint(1)',
            DataType::TxtArea, DataType::Source, DataType::Other,
            DataType::ArrayType, DataType::SimpleArray, DataType::Json => 'text',
            DataType::ShortTime, DataType::MediumTime, DataType::LongTime,
            DataType::DateTime, DataType::TimeOnly => 'int(10)',
            DataType::Float, DataType::Decimal, DataType::Money, DataType::Currency => 'decimal(10,2)',
            DataType::Enum, DataType::TimeZone => 'varchar(32)',
            DataType::Date => 'date',
            default => 'varchar(255)',
        };
    }

    /**
     * Build the PHP literal for a typed property's default value.
     *
     * @param array<string, mixed> $field
     */
    private function phpDefaultFor(array $field, string $type): string
    {
        $default = $field['default'] ?? null;

        if (!is_scalar($default)) {
            return match ($type) {
                'int' => '0',
                'float' => '0.0',
                default => "''",
            };
        }

        if (is_bool($default)) {
            return match ($type) {
                'int' => $default ? '1' : '0',
                'float' => $default ? '1.0' : '0.0',
                default => $default ? "'1'" : "''",
            };
        }

        $column = $this->fieldStr($field, 'name');

        if ('int' === $type) {
            return $this->intLiteral($default, $column);
        }

        if ('float' === $type) {
            return $this->floatLiteral($default, $column);
        }

        return $this->phpString((string) $default);
    }

    /**
     * Render an integer default, refusing anything the cast would quietly change.
     *
     * Silently substituting a value is the wrong move for a generator: '12.9'
     * became 12, '1e-3' became 0 and a value past PHP_INT_MAX saturated, each
     * time leaving the property disagreeing with the DDL default and with what
     * the author wrote. Say so instead.
     *
     * @throws \LogicException if the default is not a lossless integer
     */
    private function intLiteral(string|int|float|bool $default, string $column): string
    {
        if (is_int($default)) {
            return (string) $default;
        }

        $trimmed = trim((string) $default);

        if (1 !== preg_match('/^[+-]?\d+$/', $trimmed)) {
            throw new \LogicException(sprintf(
                'Default %s on integer column %s is not an integer literal. It would be coerced '
                . 'to a different value than the DDL default, so declare the intended integer.',
                var_export($default, true),
                $column,
            ));
        }

        // Compare canonical strings, not floats: (float) PHP_INT_MAX and
        // (float) '9223372036854775808' are the same value, so a numeric
        // comparison cannot see the overflow that (int) silently saturates.
        if ((string) (int) $trimmed !== $this->canonicalIntString($trimmed)) {
            throw new \LogicException(sprintf(
                'Default %s on integer column %s is outside the PHP integer range and would '
                . 'saturate to PHP_INT_MAX rather than round-trip.',
                var_export($default, true),
                $column,
            ));
        }

        return (string) (int) $trimmed;
    }

    /**
     * Normalise an integer literal so it can be compared to its (int) round-trip:
     * drops a leading '+' and insignificant zeros without changing the value.
     */
    private function canonicalIntString(string $value): string
    {
        $value = ltrim($value, '+');
        $negative = str_starts_with($value, '-');
        $digits = ltrim(ltrim($value, '-'), '0');

        if ('' === $digits) {
            return '0';
        }

        return ($negative ? '-' : '') . $digits;
    }

    /**
     * Render a float default, refusing non-numeric and non-finite values.
     *
     * var_export() emits INF/NAN verbatim: valid PHP, but the repository would
     * then write a bare INF into an INSERT and the query would not parse.
     *
     * @throws \LogicException if the default is not a finite number
     */
    private function floatLiteral(string|int|float|bool $default, string $column): string
    {
        $trimmed = trim((string) $default);

        if (!is_numeric($trimmed)) {
            throw new \LogicException(sprintf(
                'Default %s on float column %s is not a number.',
                var_export($default, true),
                $column,
            ));
        }

        $value = (float) $trimmed;

        if (!is_finite($value)) {
            throw new \LogicException(sprintf(
                'Default %s on float column %s is not finite; the repository would write a bare '
                . 'INF into the INSERT and the query would not parse.',
                var_export($default, true),
                $column,
            ));
        }

        return var_export($value, true);
    }

    /**
     * Build the trait import and in-class `use` lines for an entity.
     *
     * @param list<string> $traits
     * @param list<string> $alreadyImported FQCNs the template imports and uses itself
     * @return array{0: string, 1: string} [import lines, in-class use lines]
     */
    private function buildTraitLines(array $traits, array $alreadyImported = []): array
    {
        $imports = '';
        $useLines = '';
        $seen = $alreadyImported;

        foreach ($traits as $trait) {
            $fqcn = $this->qualifyTrait($trait);
            if (in_array($fqcn, $seen, true)) {
                continue;
            }

            $seen[] = $fqcn;
            $imports .= "use {$fqcn};\n";
            $useLines .= '    use ' . $this->shortClassName($fqcn) . ";\n";
        }

        return [$imports, $useLines];
    }

    /**
     * Qualify a trait name so the generated `use` statement resolves.
     *
     * addTraits() is documented to take fully-qualified names, but a bare
     * 'MultiLingualTrait' is the natural thing to write and would otherwise
     * emit an import that fatals at class load. Bare names resolve against
     * Xmf\Object, where the composable entity traits live.
     */
    private function qualifyTrait(string $trait): string
    {
        $fqcn = ltrim($trait, '\\');

        return str_contains($fqcn, '\\') ? $fqcn : 'Xmf\\Object\\' . $fqcn;
    }

    /**
     * Reject a trait that cannot legally be composed onto an attribute entity.
     *
     * An attribute entity has no initVar() and no \XoopsObject parent, so a
     * trait that needs either produces a class that fatals the moment it loads.
     * Failing here — with the fix in the message — beats emitting that class.
     *
     * @throws \LogicException if the trait requires a XoopsObject host
     */
    private function assertTraitFits(string $fqcn, string $className, EntityStyle $style): void
    {
        $reason = null;
        $isAttribute = EntityStyle::Attribute === $style;

        if ($isAttribute && in_array($fqcn, self::XOOPS_ONLY_TRAITS, true)) {
            $reason = 'it relies on \XoopsObject internals';
        } elseif (trait_exists($fqcn)) {
            $ref = new \ReflectionClass($fqcn);

            foreach ($ref->getMethods() as $method) {
                if ($method->isAbstract()) {
                    // Applies to BOTH styles: the generator never implements the hook,
                    // so the class fatals at load either way — "contains 1 abstract
                    // method and must therefore be declared abstract".
                    $reason = sprintf(
                        'it declares the abstract method %s(), which the generated entity does not implement',
                        $method->getName(),
                    );
                    break;
                }
            }

            if ($isAttribute && null === $reason && null !== ($clash = $this->firstBridgeCollision($ref))) {
                $reason = sprintf(
                    'it redeclares %s(), which EntityBridge already provides — PHP rejects the conflict at class load',
                    $clash,
                );
            }
        }

        if (null === $reason) {
            return;
        }

        $preset = FieldPreset::forTrait($fqcn);
        $remedy = null !== $preset
            ? sprintf('Adopt FieldPreset::%s instead — it contributes the same columns.', $preset->name)
            : 'Declare the columns it would have added as ordinary fields instead.';

        throw new \LogicException(sprintf(
            'Trait %s cannot be composed onto entity %s because %s. %s',
            $fqcn,
            $className,
            $reason,
            $remedy,
        ));
    }

    /**
     * The first method a trait declares that EntityBridge also declares.
     *
     * A blocklist alone rots: XmfObjectTrait needs no abstract method and is not
     * obviously XoopsObject-bound, yet its isNew() collides with the bridge's and
     * fatals. Comparing method names catches that class of conflict generically.
     *
     * @param \ReflectionClass<object> $trait
     */
    private function firstBridgeCollision(\ReflectionClass $trait): ?string
    {
        if (!trait_exists(self::ENTITY_BRIDGE_TRAIT)) {
            return null;
        }

        // A trait that composes EntityBridge itself shares the very same methods —
        // PHP resolves that to one definition, not a conflict. Only a trait
        // declaring its own rival implementation is a problem.
        if ($this->usesBridge($trait)) {
            return null;
        }

        $bridgeMethods = [];
        foreach ((new \ReflectionClass(self::ENTITY_BRIDGE_TRAIT))->getMethods() as $method) {
            $bridgeMethods[] = $method->getName();
        }

        foreach ($trait->getMethods() as $method) {
            if (in_array($method->getName(), $bridgeMethods, true)) {
                return $method->getName();
            }
        }

        return null;
    }

    /**
     * Whether a trait composes EntityBridge, directly or through another trait.
     *
     * @param \ReflectionClass<object> $trait
     */
    private function usesBridge(\ReflectionClass $trait): bool
    {
        foreach ($trait->getTraitNames() as $name) {
            if ($name === self::ENTITY_BRIDGE_TRAIT) {
                return true;
            }

            if ($this->usesBridge(new \ReflectionClass($name))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Render a value as a single-quoted PHP string literal.
     */
    private function phpString(string $value): string
    {
        return "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $value) . "'";
    }

    /**
     * Extract a string value from a field definition array.
     *
     * @param array<string, mixed> $field
     */
    private function fieldStr(array $field, string $key, string $default = ''): string
    {
        $value = $field[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }

    /**
     * Extract the field name at a specific index.
     *
     * @param list<array<string, mixed>> $fields
     */
    private function extractFieldName(array $fields, int $index): ?string
    {
        if (!isset($fields[$index])) {
            return null;
        }
        $name = $fields[$index]['name'] ?? null;

        return is_string($name) ? $name : null;
    }

    private function entityTemplate(): string
    {
        return <<<'TPL'
<?php

declare(strict_types=1);

namespace {{namespace}};

use Xmf\Object\ChangeTrackingTrait;
{{traitImports}}
class {{className}} extends \XoopsObject
{
    use ChangeTrackingTrait;
{{traitUseLines}}
    public function __construct()
    {
{{initVarLines}}
    }
}
TPL;
    }

    private function attributeEntityTemplate(): string
    {
        return <<<'TPL'
<?php

declare(strict_types=1);

namespace {{namespace}};

{{importLines}}
#[Table({{tableName}})]
class {{className}}{{implementsClause}}
{
    use EntityBridge;
{{traitUseLines}}
{{propertyLines}}
}
TPL;
    }

    private function repositoryTemplate(): string
    {
        return <<<'TPL'
<?php

declare(strict_types=1);

namespace {{namespace}};

use Xmf\Event\EventBus;
use Xmf\Repository\EntityRepository;

/**
 * Repository for {{className}} entities.
 */
class {{className}}Repository extends EntityRepository
{
    public function __construct(\XoopsDatabase $db, ?EventBus $eventBus = null)
    {
        parent::__construct($db, {{className}}::class, $eventBus);
    }

    protected function beforeSave(object $entity): bool
    {
        if (!method_exists($entity, 'setVar')) {
            return true;
        }

        $now = time();
        if (method_exists($entity, 'isNew') && $entity->isNew()) {
            $entity->setVar('date_created', $now);
        }

        $entity->setVar('date_updated', $now);

        return true;
    }
}
TPL;
    }

    private function handlerTemplate(): string
    {
        return <<<'TPL'
<?php

declare(strict_types=1);

namespace {{namespace}};

use Xmf\Repository\HandlerTrait;

class {{className}}Handler extends \XoopsPersistableObjectHandler
{
    use HandlerTrait;

    public function __construct(\XoopsDatabase $db)
    {
        parent::__construct($db, '{{tableName}}', {{className}}::class, '{{primaryKey}}', '{{nameField}}');
    }

    protected function beforeSave(object $entity): bool
    {
        if (method_exists($entity, 'setVar')) {
            $entity->setVar('date_updated', time());
        }

        return true;
    }

    protected function beforeInsert(object $entity): bool
    {
        if (method_exists($entity, 'setVar')) {
            $entity->setVar('date_created', time());
        }

        return true;
    }
}
TPL;
    }

    /**
     * Extract short class name from FQCN.
     */
    private function shortClassName(string $fqcn): string
    {
        $parts = explode('\\', $fqcn);

        return end($parts);
    }
}
