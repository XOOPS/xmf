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

namespace Xmf\Database;

/**
 * Abstract migration with up/down methods and convenience helpers.
 *
 * @tier     api
 * @source   Pi Engine
 * @requires PHP 8.4+
 */
abstract class Migration
{
    abstract public function up(\XoopsDatabase $db): void;
    abstract public function down(\XoopsDatabase $db): void;
    abstract public function version(): string;

    /**
     * @param array<string, string> $columns column_name => definition
     */
    protected function createTable(\XoopsDatabase $db, string $table, array $columns): void
    {
        $colDefs = [];
        foreach ($columns as $name => $def) {
            $colDefs[] = $name . ' ' . $def;
        }
        $sql = 'CREATE TABLE IF NOT EXISTS ' . $db->prefix($table)
             . ' (' . implode(', ', $colDefs) . ')';
        $db->exec($sql);
    }

    protected function addColumn(\XoopsDatabase $db, string $table, string $column, string $definition): void
    {
        $sql = 'ALTER TABLE ' . $db->prefix($table) . ' ADD COLUMN ' . $column . ' ' . $definition;
        $db->exec($sql);
    }

    protected function dropColumn(\XoopsDatabase $db, string $table, string $column): void
    {
        $sql = 'ALTER TABLE ' . $db->prefix($table) . ' DROP COLUMN ' . $column;
        $db->exec($sql);
    }

    /**
     * @param string[] $columns
     */
    protected function addIndex(\XoopsDatabase $db, string $table, string $name, array $columns): void
    {
        $prefixedTable = $db->prefix($table);
        $indexName = $prefixedTable . '_' . $name;
        $sql = 'CREATE INDEX IF NOT EXISTS ' . $indexName . ' ON ' . $prefixedTable
             . ' (' . implode(', ', $columns) . ')';
        $db->exec($sql);
    }
}
