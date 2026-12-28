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
 * Generates MySQL DDL statements from Blueprint definitions.
 *
 * Converts fluent schema descriptions into deterministic CREATE TABLE
 * and ALTER TABLE SQL strings. MySQL-specific (uses backtick quoting,
 * InnoDB engine, utf8mb4 charset).
 *
 * Usage:
 *   $generator = new MySqlGenerator();
 *   $sql = $generator->createTable('xmf_articles', $blueprint);
 *   $alterSql = $generator->alterTable('xmf_articles', $blueprint);
 */
final class MySqlGenerator
{
    /**
     * Generate a CREATE TABLE statement from a Blueprint.
     *
     * @param string $table Full table name (already prefixed)
     */
    public function createTable(string $table, Blueprint $blueprint): string
    {
        $lines = [];

        foreach ($blueprint->columns() as $column) {
            $lines[] = '  ' . $this->columnSql($column);
        }

        // Auto-detect primary key from column definitions
        $primaryColumns = [];
        foreach ($blueprint->columns() as $column) {
            if ($column->isPrimary()) {
                $primaryColumns[] = $this->quoteIdentifier($column->getName());
            }
        }
        if ($primaryColumns !== []) {
            $lines[] = '  PRIMARY KEY (' . implode(', ', $primaryColumns) . ')';
        }

        // Explicit indexes
        foreach ($blueprint->indexes() as $index) {
            $lines[] = '  ' . $this->indexSql($index);
        }

        return 'CREATE TABLE ' . $this->quoteIdentifier($table) . " (\n"
            . implode(",\n", $lines) . "\n"
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    }

    /**
     * Generate ALTER TABLE statements from a Blueprint.
     *
     * Returns individual ALTER TABLE statements — one per operation group.
     *
     * @param string $table Full table name (already prefixed)
     * @return list<string>
     */
    public function alterTable(string $table, Blueprint $blueprint): array
    {
        $statements = [];
        $alterParts = [];

        // Add columns
        foreach ($blueprint->columns() as $column) {
            $alterParts[] = 'ADD COLUMN ' . $this->columnSql($column);
        }

        // Drop columns
        foreach ($blueprint->dropColumns() as $name) {
            $alterParts[] = 'DROP COLUMN ' . $this->quoteIdentifier($name);
        }

        if ($alterParts !== []) {
            $statements[] = 'ALTER TABLE ' . $this->quoteIdentifier($table) . "\n  "
                . implode(",\n  ", $alterParts);
        }

        // Indexes are separate ALTER statements
        foreach ($blueprint->indexes() as $index) {
            $statements[] = 'ALTER TABLE ' . $this->quoteIdentifier($table) . "\n  ADD "
                . $this->indexSql($index);
        }

        return $statements;
    }

    /**
     * Generate SQL for a single column definition.
     */
    private function columnSql(ColumnDefinition $column): string
    {
        $sql = $this->quoteIdentifier($column->getName()) . ' ' . $this->resolveType($column);

        if ($column->isUnsigned()) {
            $sql .= ' UNSIGNED';
        }

        if ($column->isNullable()) {
            $sql .= ' NULL';
        } else {
            $sql .= ' NOT NULL';
        }

        if ($column->hasDefault()) {
            if ($column->getDefaultExpression() !== null) {
                $sql .= ' DEFAULT ' . $column->getDefaultExpression();
            } else {
                $sql .= ' DEFAULT ' . $this->quoteValue($column->getDefault());
            }
        }

        if ($column->isAutoIncrement()) {
            $sql .= ' AUTO_INCREMENT';
        }

        return $sql;
    }

    /**
     * Generate SQL for an index definition.
     */
    private function indexSql(IndexDefinition $index): string
    {
        $cols = implode(', ', array_map(
            fn(string $c) => $this->quoteIdentifier($c),
            $index->columns,
        ));

        if ($index->primary) {
            return "PRIMARY KEY ({$cols})";
        }

        $keyword = $index->unique ? 'UNIQUE KEY' : 'KEY';
        return "{$keyword} {$this->quoteIdentifier($index->name)} ({$cols})";
    }

    /**
     * Map abstract column types to MySQL types.
     */
    private function resolveType(ColumnDefinition $column): string
    {
        $type = strtolower($column->getType());
        $length = $column->getLength();

        return match ($type) {
            'varchar', 'string' => 'VARCHAR(' . ($length ?? 191) . ')',
            'int', 'integer' => 'INT',
            'bigint' => 'BIGINT',
            'smallint' => 'SMALLINT',
            'tinyint' => 'TINYINT',
            'text' => 'TEXT',
            'mediumtext' => 'MEDIUMTEXT',
            'longtext' => 'LONGTEXT',
            'boolean', 'bool' => 'TINYINT(1)',
            'json' => 'JSON',
            'timestamp' => 'TIMESTAMP',
            'datetime' => 'DATETIME',
            'date' => 'DATE',
            'float' => 'FLOAT',
            'double' => 'DOUBLE',
            'decimal' => 'DECIMAL(' . ($length ?? 10) . ',2)',
            'blob' => 'BLOB',
            'enum' => 'ENUM',
            default => strtoupper($type),
        };
    }

    /**
     * Quote a SQL identifier with backticks.
     */
    private function quoteIdentifier(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /**
     * Quote a literal value for use in DEFAULT clauses.
     */
    private function quoteValue(int|float|string|bool|null $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return "'" . str_replace("'", "''", $value) . "'";
    }
}
