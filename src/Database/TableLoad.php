<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Database;

use Xmf\Yaml;

/**
 * Xmf\Database\TableLoad
 *
 * load a database table
 *
 * @category  Xmf\Database\TableLoad
 * @package   Xmf
 * @author    Richard Griffith <richard@geekwright.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
class TableLoad
{
    use WriteStatementTrait;

    /**
     * loadTableFromArray
     *
     * @param string                       $table name of table to load without prefix
     * @param array<int, array<string, mixed>> $data  array of rows to insert
     *                                         Each element of the outer array represents a single table row.
     *                                         Each row is an associative array in 'column' => 'value' format.
     *
     * @return int number of rows inserted
     */
    public static function loadTableFromArray($table, $data)
    {
        /** @var \XoopsDatabase */
        $db = \XoopsDatabaseFactory::getDatabaseConnection();

        $prefixedTable = static::quoteIdentifier($db->prefix($table));
        $count = 0;

        foreach ($data as $row) {
            $insertInto = 'INSERT INTO ' . $prefixedTable . ' (';
            $valueClause = ' VALUES (';
            $first = true;
            foreach ($row as $column => $value) {
                if ($first) {
                    $first = false;
                } else {
                    $insertInto .= ', ';
                    $valueClause .= ', ';
                }

                $insertInto .= static::quoteIdentifier($column);
                $valueClause .= $db->quote($value);
            }

            $sql = $insertInto . ') ' . $valueClause . ')';

            // INSERT is a write — prefer exec() where the connection provides it,
            // falling back to queryF() on cores that predate exec().
            $result = static::executeWrite($db, $sql);
            if (false !== $result) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * loadTableFromYamlFile
     *
     * @param string $table    name of table to load without prefix
     * @param string $yamlFile name of file containing data dump in YAML format
     *
     * @return int number of rows inserted
     */
    public static function loadTableFromYamlFile($table, $yamlFile)
    {
        $count = 0;

        $data = Yaml::readWrapped($yamlFile); // work with phpmyadmin YAML dumps
        if (false !== $data) {
            $count = static::loadTableFromArray($table, $data);
        }

        return $count;
    }

    /**
     * truncateTable - empty a database table
     *
     * @param string $table name of table to truncate
     *
     * @return int|false number of affected rows, or false if the statement failed
     */
    public static function truncateTable($table)
    {
        /** @var \XoopsDatabase */
        $db = \XoopsDatabaseFactory::getDatabaseConnection();

        $prefixedTable = static::quoteIdentifier($db->prefix($table));
        $sql = 'TRUNCATE TABLE ' . $prefixedTable;
        // TRUNCATE is DDL — prefer exec() where the connection provides it,
        // falling back to queryF() on cores that predate exec().
        if (false === static::executeWrite($db, $sql)) {
            return false;
        }
        $rows = $db->getAffectedRows();

        return is_numeric($rows) ? (int) $rows : 0;
    }

    /**
     * countRows - get count of rows in a table
     *
     * @param string           $table    name of table to count
     * @param \CriteriaElement $criteria optional criteria
     *
     * @return int number of rows
     */
    public static function countRows($table, $criteria = null)
    {
        /** @var \XoopsDatabase */
        $db = \XoopsDatabaseFactory::getDatabaseConnection();

        $prefixedTable = static::quoteIdentifier($db->prefix($table));
        $sql = 'SELECT COUNT(*) as `count` FROM ' . $prefixedTable . ' ';
        if (isset($criteria) && is_subclass_of($criteria, '\CriteriaElement')) {
            /** @var  \CriteriaCompo $criteria */
            $sql .= $criteria->renderWhere();
        }
        $result = $db->query($sql);
        if (!$result instanceof \mysqli_result) {
            return 0;
        }
        $row = $db->fetchArray($result);
        $db->freeRecordSet($result);
        return is_array($row) ? (int) $row['count'] : 0;
    }

    /**
     * extractRows - get rows, all or a subset, from a table as an array
     *
     * @param string           $table       name of table to count
     * @param \CriteriaElement $criteria    optional criteria
     * @param string[]         $skipColumns do not include columns in this list
     *
     * @return array|false table rows; false when the query failed (an empty table is [])
     */
    public static function extractRows($table, $criteria = null, $skipColumns = array())
    {
        /** @var \XoopsDatabase */
        $db = \XoopsDatabaseFactory::getDatabaseConnection();

        $prefixedTable = static::quoteIdentifier($db->prefix($table));
        $sql = 'SELECT * FROM ' . $prefixedTable . ' ';
        if (isset($criteria) && is_subclass_of($criteria, '\CriteriaElement')) {
            /** @var  \CriteriaCompo $criteria */
            $sql .= $criteria->renderWhere();
        }
        $rows = array();
        try {
            $result = $db->query($sql);
            if (!is_object($result)) {
                // false (failed) or true (no result set): no rows to read
                return false;
            }
            try {
                while (false !== ($row = $db->fetchArray($result))) {
                    $rows[] = $row;
                }
                if ($db->errno() !== 0) {
                    return false;
                }
            } finally {
                $db->freeRecordSet($result);
            }
        } catch (\Throwable) {
            return false;
        }

        if (!empty($skipColumns)) {
            foreach ($rows as $index => $row) {
                foreach ($skipColumns as $column) {
                    unset($rows[$index][$column]);
                }
            }
        }

        return $rows;
    }

    /**
     * Save table data to a YAML file
     *
     * @param string           $table name of table to load without prefix
     * @param string           $yamlFile name of file containing data dump in YAML format
     * @param \CriteriaElement $criteria optional criteria
     * @param string[]         $skipColumns do not include columns in this list
     *
     * @return bool true on success, false on error
     */
    public static function saveTableToYamlFile($table, $yamlFile, $criteria = null, $skipColumns = array())
    {
        $rows = static::extractRows($table, $criteria, $skipColumns);
        if (false === $rows) {
            return false;
        }

        $count = Yaml::save($rows, $yamlFile);

        return (false !== $count);
    }
}
