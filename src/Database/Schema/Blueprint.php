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

namespace Xmf\Database\Schema;

/**
 * Fluent table schema builder for migrations.
 *
 * Collects column definitions, indexes, and drop operations, then
 * hands them to MySqlGenerator for SQL generation.
 *
 * Usage:
 *   $blueprint = new Blueprint();
 *   $blueprint->id();
 *   $blueprint->string('title', 191);
 *   $blueprint->text('body');
 *   $blueprint->integer('status')->unsigned()->default(0);
 *   $blueprint->integer('created_at')->unsigned();
 *   $blueprint->index(['status'], 'idx_status');
 */
final class Blueprint
{
    /** @var list<ColumnDefinition> */
    private array $columns = [];

    /** @var list<IndexDefinition> */
    private array $indexes = [];

    /** @var list<string> */
    private array $drops = [];

    // ---------------------------------------------------------------
    // Column shortcuts
    // ---------------------------------------------------------------

    /**
     * Add an auto-incrementing unsigned integer primary key.
     */
    public function id(string $name = 'id'): ColumnDefinition
    {
        $col = new ColumnDefinition($name, 'int');
        $col->unsigned()->autoIncrement()->primary();
        $this->columns[] = $col;
        return $col;
    }

    /**
     * Add an INT column.
     */
    public function integer(string $name, bool $unsigned = false): ColumnDefinition
    {
        $col = new ColumnDefinition($name, 'int');
        if ($unsigned) {
            $col->unsigned();
        }
        $this->columns[] = $col;
        return $col;
    }

    /**
     * Add a VARCHAR column.
     */
    public function string(string $name, int $length = 191): ColumnDefinition
    {
        $col = new ColumnDefinition($name, 'varchar', $length);
        $this->columns[] = $col;
        return $col;
    }

    /**
     * Add a TEXT column.
     */
    public function text(string $name): ColumnDefinition
    {
        $col = new ColumnDefinition($name, 'text');
        $this->columns[] = $col;
        return $col;
    }

    /**
     * Add a BOOLEAN (TINYINT(1)) column.
     */
    public function boolean(string $name): ColumnDefinition
    {
        $col = new ColumnDefinition($name, 'boolean');
        $this->columns[] = $col;
        return $col;
    }

    /**
     * Add a JSON column.
     */
    public function json(string $name): ColumnDefinition
    {
        $col = new ColumnDefinition($name, 'json');
        $this->columns[] = $col;
        return $col;
    }

    /**
     * Add a TIMESTAMP column.
     */
    public function timestamp(string $name): ColumnDefinition
    {
        $col = new ColumnDefinition($name, 'timestamp');
        $this->columns[] = $col;
        return $col;
    }

    /**
     * Add a column with an explicit type.
     */
    public function column(string $type, string $name, ?int $length = null): ColumnDefinition
    {
        $col = new ColumnDefinition($name, $type, $length);
        $this->columns[] = $col;
        return $col;
    }

    // ---------------------------------------------------------------
    // Index shortcuts
    // ---------------------------------------------------------------

    /**
     * Add a regular index.
     *
     * @param list<string> $columns
     */
    public function index(array $columns, ?string $name = null): self
    {
        $name ??= 'idx_' . implode('_', $columns);
        $this->indexes[] = new IndexDefinition($name, $columns);
        return $this;
    }

    /**
     * Add a unique index.
     *
     * @param list<string> $columns
     */
    public function unique(array $columns, ?string $name = null): self
    {
        $name ??= 'uq_' . implode('_', $columns);
        $this->indexes[] = new IndexDefinition($name, $columns, unique: true);
        return $this;
    }

    /**
     * Add a primary key constraint.
     *
     * @param list<string> $columns
     */
    public function primary(array $columns, ?string $name = null): self
    {
        $name ??= 'pk_' . implode('_', $columns);
        $this->indexes[] = new IndexDefinition($name, $columns, primary: true);
        return $this;
    }

    // ---------------------------------------------------------------
    // Drop operations (for ALTER TABLE)
    // ---------------------------------------------------------------

    /**
     * Mark a column for removal (used in alter operations).
     */
    public function dropColumn(string $name): self
    {
        $this->drops[] = $name;
        return $this;
    }

    // ---------------------------------------------------------------
    // Accessors
    // ---------------------------------------------------------------

    /**
     * @return list<ColumnDefinition>
     */
    public function columns(): array
    {
        return $this->columns;
    }

    /**
     * @return list<IndexDefinition>
     */
    public function indexes(): array
    {
        return $this->indexes;
    }

    /**
     * @return list<string>
     */
    public function dropColumns(): array
    {
        return $this->drops;
    }
}
