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

use Xmf\Language;

/**
 * Xmf\Database\Tables
 *
 * inspired by Yii CDbMigration
 *
 * Build a work queue of database changes needed to implement new and
 * changed tables. Define table(s) you are dealing with and any desired
 * change(s). If the changes are already in place (i.e. the new column
 * already exists) no work is added. Then executeQueue() to process the
 * whole set.
 *
 * @category  Xmf\Database\Tables
 * @package   Xmf
 * @author    Richard Griffith <richard@geekwright.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
class Tables
{
    use WriteStatementTrait;

    /**
     * @var \XoopsDatabase
     */
    protected $db;

    /**
     * @var string
     */
    protected $databaseName;

    /**
     * @var array Tables
     */
    protected $tables;

    /**
     * @var array Work queue
     */
    protected $queue;

    /**
     * @var string last error message
     */
    protected $lastError;

    /**
     * @var int last error number
     */
    protected $lastErrNo;

    /**
     * @var bool whether a backslash is an ordinary character on this connection (SQL mode NO_BACKSLASH_ESCAPES)
     */
    private $backslashIsPlain = false;

    /**
     * Constructor
     *
     */
    public function __construct()
    {
        Language::load('xmf');

        $this->db = \XoopsDatabaseFactory::getDatabaseConnection();
        $this->databaseName = XOOPS_DB_NAME;
        $this->resetQueue();
    }

    /**
     * Return a table name, prefixed with site table prefix
     *
     * @param string $table table name to contain prefix
     *
     * @return string table name with prefix
     */
    protected function name($table)
    {
        return $this->db->prefix($table);
    }

    /**
     * Add new column for table to the work queue
     *
     * @param string $table      table to contain the column
     * @param string $column     name of column to add
     * @param string $attributes column_definition
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function addColumn($table, $column, $attributes)
    {
        $columnDef = array(
            'name' => $column,
            'attributes' => $attributes
        );

        // Find table def.
        if (isset($this->tables[$table])) {
            $tableDef = &$this->tables[$table];
            // Is this on a table we are adding?
            if (isset($tableDef['create']) && $tableDef['create']) {
                array_push($tableDef['columns'], $columnDef);
            } else {
                foreach ($tableDef['columns'] as $col) {
                    if (strcasecmp($col['name'], $column) === 0) {
                        return true;
                    }
                }
                $this->queue[] = "ALTER TABLE {$this->quoteIdentifier($tableDef['name'])}"
                    . " ADD COLUMN {$this->quoteIdentifier($column)} {$columnDef['attributes']}";
                array_push($tableDef['columns'], $columnDef);
            }
        } else {
            return $this->tableNotEstablished();
        }

        return true; // exists or is added to queue
    }

    /**
     * Add new primary key definition for table to work queue
     *
     * @param string $table  table
     * @param string $column column or comma separated list of columns
     *                       to use as primary key
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function addPrimaryKey($table, $column)
    {
        $columns = str_getcsv($column, ',', '"', '');
        $columnList = '';
        $firstComma = '';
        foreach ($columns as $col) {
            $columnList .= $firstComma . $this->quoteIndexColumnName((string) $col);
            $firstComma = ', ';
        }
        if (isset($this->tables[$table])) {
            if (isset($this->tables[$table]['create']) && $this->tables[$table]['create']) {
                $this->tables[$table]['keys']['PRIMARY']['columns'] = $columnList;
            } else {
                $this->queue[] = "ALTER TABLE {$this->quoteIdentifier($this->tables[$table]['name'])} ADD PRIMARY KEY({$columnList})";
            }
        } else {
            return $this->tableNotEstablished();
        }

        return true;
    }

    /**
     * Add new index definition for index to work queue
     *
     * @param string $name   name of index to add
     * @param string $table  table indexed
     * @param string $column column or a comma separated list of columns
     *                        to use as the key
     * @param bool   $unique true if index is to be unique
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function addIndex($name, $table, $column, $unique = false)
    {
        $columns = str_getcsv($column, ',', '"', '');
        $columnList = '';
        $firstComma = '';
        foreach ($columns as $col) {
            $columnList .= $firstComma . $this->quoteIndexColumnName((string) $col);
            $firstComma = ', ';
        }
        if (isset($this->tables[$table])) {
            $tableDef = &$this->tables[$table];
            if (isset($tableDef['create']) && $tableDef['create']) {
                if (!isset($tableDef['keys']) || !is_array($tableDef['keys'])) {
                    $tableDef['keys'] = [];
                }
                $tableDef['keys'][$name] = [
                    'columns' => $columnList,
                    'unique' => (bool) $unique,
                ];
            } else {
                $add = ($unique ? 'ADD UNIQUE INDEX' : 'ADD INDEX');
                $tableName = isset($tableDef['name']) && is_string($tableDef['name']) ? $tableDef['name'] : $table;
                $this->queue[] = "ALTER TABLE {$this->quoteIdentifier($tableName)} {$add} {$this->quoteIdentifier($name)} ({$columnList})";
            }
        } else {
            return $this->tableNotEstablished();
        }

        return true;
    }

    /**
     * Backtick quote the column names used in index creation.
     *
     * Handles prefix indexed columns specified as name(length) - i.e. name(20).
     *
     * @param string $columnName column name to quote with optional prefix length
     *
     * @return string
     */
    protected function quoteIndexColumnName($columnName)
    {
        $column = trim($columnName);

        // only a numeric prefix length is split off; anything else stays part of the name
        if (preg_match('/^(.+?)\s*\((\d+)\)\z/', $column, $matches)) {
            return $this->quoteIdentifier($matches[1]) . " ({$matches[2]})";
        }

        return $this->quoteIdentifier($column);
    }

    /**
     * Load table schema from database, or starts new empty schema if
     * table does not exist
     *
     * @param string $table table
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function addTable($table)
    {
        if (isset($this->tables[$table])) {
            return true;
        }
        $tableDef = $this->getTable($table);
        if (is_array($tableDef)) {
            $this->tables[$table] = $tableDef;

            return true;
        } else {
            if ($tableDef === true) {
                $tableDef = array(
                    'name' => $this->name($table),
                    'options' => 'ENGINE=InnoDB',
                    'columns' => array(),
                    'keys' => array(),
                    'create' => true,
                );
                $this->tables[$table] = $tableDef;

                $this->queue[] = array('createtable' => $table);

                return true;
            } else {
                return false;
            }
        }
    }

    /**
     * AddTable only if it exists
     *
     * @param string $table table
     *
     * @return bool true if table exists, false otherwise
     */
    public function useTable($table)
    {
        if (isset($this->tables[$table])) {
            return true;
        }
        $tableDef = $this->getTable($table);
        if (is_array($tableDef)) {
            $this->tables[$table] = $tableDef;
            return true;
        }
        return false;
    }

    /**
     * Get column attributes
     *
     * @param string $table  table containing the column
     * @param string $column column to alter
     *
     * @return string|false attribute string, or false if error encountered
     */
    public function getColumnAttributes($table, $column)
    {
        // Find table def.
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            // loop through and find the column
            foreach ($tableDef['columns'] as $col) {
                if (strcasecmp($col['name'], $column) === 0) {
                    return $col['attributes'];
                }
            }
        }

        return false;
    }

    /**
     * Get indexes for a table
     *
     * @param string $table get indexes for this named table
     *
     * @return array|false array of indexes, or false if error encountered
     */
    public function getTableIndexes($table)
    {
        // Find table def.
        if (isset($this->tables[$table]) && isset($this->tables[$table]['keys'])) {
            return $this->tables[$table]['keys'];
        }

        return false;
    }

    /**
     * Add alter column operation to the work queue
     *
     * @param string $table      table containing the column
     * @param string $column     column to alter
     * @param string $attributes new column_definition
     * @param string $newName    new name for column, blank to keep same
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function alterColumn($table, $column, $attributes, $newName = '')
    {
        if (empty($newName)) {
            $newName = $column;
        }
        // Find table def.
        if (isset($this->tables[$table])) {
            $tableDef = &$this->tables[$table];
            // Is this on a table we are adding?
            if (isset($tableDef['create']) && $tableDef['create']) {
                // loop through and find the column
                foreach ($tableDef['columns'] as &$col) {
                    if (strcasecmp($col['name'], $column) === 0) {
                        $col['name'] = $newName;
                        $col['attributes'] = $attributes;
                        break;
                    }
                }

                return true;
            } else {
                $this->queue[] = "ALTER TABLE {$this->quoteIdentifier($tableDef['name'])} " .
                    "CHANGE COLUMN {$this->quoteIdentifier($column)} {$this->quoteIdentifier($newName)} {$attributes} ";
                // loop through and find the column
                foreach ($tableDef['columns'] as &$col) {
                    if (strcasecmp($col['name'], $column) === 0) {
                        $col['name'] = $newName;
                        $col['attributes'] = $attributes;
                        break;
                    }
                }
            }
        } else {
            return $this->tableNotEstablished();
        }

        return true;
    }

    /**
     * Loads table schema from database, and adds newTable with that
     * schema to the queue
     *
     * @param string $table    existing table
     * @param string $newTable new table
     * @param bool   $withData true to copy data, false for schema only
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function copyTable($table, $newTable, $withData = false)
    {
        if (isset($this->tables[$newTable])) {
            return true;
        }
        $tableDef = $this->getTable($table);
        $copy = $this->name($newTable);
        $original = $this->name($table);

        if (is_array($tableDef)) {
            $tableDef['name'] = $copy;
            if ($withData) {
                $this->queue[] = "CREATE TABLE {$this->quoteIdentifier($copy)} LIKE {$this->quoteIdentifier($original)} ;";
                $this->queue[] = "INSERT INTO {$this->quoteIdentifier($copy)} SELECT * FROM {$this->quoteIdentifier($original)} ;";
            } else {
                $tableDef['create'] = true;
                $this->queue[] = array('createtable' => $newTable);
            }
            $this->tables[$newTable] = $tableDef;

            return true;
        } else {
            return false;
        }
    }

    /**
     * Add drop column operation to the work queue
     *
     * @param string $table  table containing the column
     * @param string $column column to drop
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function dropColumn($table, $column)
    {
        // Find table def.
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            $this->queue[] = "ALTER TABLE {$this->quoteIdentifier($tableDef['name'])} DROP COLUMN {$this->quoteIdentifier($column)}";
        } else {
            return $this->tableNotEstablished();
        }

        return true;
    }

    /**
     * Add drop index operation to the work queue
     *
     * @param string $name  name of index to drop
     * @param string $table table indexed
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function dropIndex($name, $table)
    {
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            $this->queue[] = "ALTER TABLE {$this->quoteIdentifier($tableDef['name'])} DROP INDEX {$this->quoteIdentifier($name)}";
        } else {
            return $this->tableNotEstablished();
        }

        return true;
    }

    /**
     * Add drop for all (non-PRIMARY) keys for a table to the work
     * queue. This can be used to clean up indexes with automatic names.
     *
     * @param string $table table indexed
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function dropIndexes($table)
    {
        // Find table def.
        if (isset($this->tables[$table])) {
            $tableDef = &$this->tables[$table];
            // Is this on a table we are adding?
            if (isset($tableDef['create']) && $tableDef['create']) {
                // strip everything but the PRIMARY from definition
                foreach ($tableDef['keys'] as $keyName => $key) {
                    if ($keyName !== 'PRIMARY') {
                        unset($tableDef['keys'][$keyName]);
                    }
                }
            } else {
                // build drops to strip everything but the PRIMARY
                foreach ($tableDef['keys'] as $keyName => $key) {
                    if ($keyName !== 'PRIMARY') {
                        $this->queue[] = "ALTER TABLE {$this->quoteIdentifier($tableDef['name'])} DROP INDEX {$this->quoteIdentifier($keyName)}";
                    }
                }
            }
        } else {
            return $this->tableNotEstablished();
        }

        return true;
    }

    /**
     * Add drop of PRIMARY key for a table to the work queue
     *
     * @param string $table table
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function dropPrimaryKey($table)
    {
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            $this->queue[] = "ALTER TABLE {$this->quoteIdentifier($tableDef['name'])} DROP PRIMARY KEY ";
        } else {
            return $this->tableNotEstablished();
        }

        return true;
    }

    /**
     * Add drop of table to the work queue
     *
     * @param string $table table
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function dropTable($table)
    {
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            $this->queue[] = "DROP TABLE {$this->quoteIdentifier($tableDef['name'])} ";
            unset($this->tables[$table]);
        }
        // no table is not an error since we are dropping it anyway
        return true;
    }


    /**
     * Add rename table operation to the work queue
     *
     * @param string $table   table
     * @param string $newName new table name
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function renameTable($table, $newName)
    {
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            $newTable = $this->name($newName);
            $this->queue[] = "ALTER TABLE {$this->quoteIdentifier($tableDef['name'])} RENAME TO {$this->quoteIdentifier($newTable)}";
            $tableDef['name'] = $newTable;
            $this->tables[$newName] = $tableDef;
            unset($this->tables[$table]);
        } else {
            return $this->tableNotEstablished();
        }

        return true;
    }

    /**
     * Add alter table table_options (ENGINE, DEFAULT CHARSET, etc.)
     * to work queue
     *
     * @param string $table   table
     * @param string $options table_options
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function setTableOptions($table, $options)
    {
        if (isset($this->tables[$table])) {
            $tableDef = &$this->tables[$table];
            // Is this on a table we are adding?
            if (isset($tableDef['create']) && $tableDef['create']) {
                $tableDef['options'] = $options;
                return true;
            } else {
                $this->queue[] = "ALTER TABLE {$this->quoteIdentifier($tableDef['name'])} {$options} ";
                $tableDef['options'] = $options;
                return true;
            }
        } else {
            return $this->tableNotEstablished();
        }
    }


    /**
     * Clear the work queue
     *
     * @return void
     */
    public function resetQueue()
    {
        $this->tables = array();
        $this->queue  = array();
    }

    /**
     * Executes the work queue
     *
     * @param bool $force true to force updates even if this is a 'GET' request
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function executeQueue($force = false)
    {
        $this->expandQueue();
        foreach ($this->queue as &$ddl) {
            if (is_array($ddl)) {
                if (isset($ddl['createtable'])) {
                    $ddl = $this->renderTableCreate($ddl['createtable']);
                }
            }
            if (!is_string($ddl)) {
                $this->lastError = 'Failed to render DDL';
                $this->lastErrNo = -1;
                return false;
            }
            // execSql() records the error, including its own GET-request refusal
            $result = $this->execSql($ddl, $force);
            if (!$result) {
                return false;
            }
        }

        return true;
    }


    /**
     * Create a DELETE statement and add it to the work queue
     *
     * @param string                 $table    table
     * @param string|\CriteriaElement $criteria string where clause or object criteria
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function delete($table, $criteria)
    {
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            $where = '';
            if (is_scalar($criteria)) {
                $where = $criteria;
            } elseif (is_object($criteria)) {
                /** @var  \CriteriaCompo $criteria */
                $where = $criteria->renderWhere();
            }
            $this->queue[] = "DELETE FROM {$this->quoteIdentifier($tableDef['name'])} {$where}";
        } else {
            return $this->tableNotEstablished();
        }

        return true;
    }

    /**
     * Create an INSERT SQL statement and add it to the work queue.
     *
     * @param string  $table      table
     * @param array   $columns    array of 'column'=>'value' entries
     * @param boolean $quoteValue true to quote values, false if caller handles quoting
     *
     * @return boolean true if no errors, false if errors encountered
     */
    public function insert($table, $columns, $quoteValue = true)
    {
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            $colSql = '';
            $valSql = '';
            foreach ($tableDef['columns'] as $col) {
                if (!isset($col['name']) || !is_string($col['name'])) {
                    trigger_error(
                        'Skipping malformed column definition in ' . __METHOD__ . ': ' . var_export($col, true),
                        E_USER_WARNING
                    );
                    continue;
                }

                $columnName = $col['name'];
                $comma = empty($colSql) ? '' : ', ';
                if (isset($columns[$columnName])) {
                    $colSql .= $comma . $this->quoteIdentifier($columnName);
                    $valSql .= $comma
                        . ($quoteValue ? $this->db->quote($columns[$columnName]) : $columns[$columnName]);
                }
            }
            if ($colSql === '' || $valSql === '') {
                $this->lastError = 'No valid columns supplied for insert';
                $this->lastErrNo = -1;
                return false;
            }
            $sql = "INSERT INTO {$this->quoteIdentifier($tableDef['name'])} ({$colSql}) VALUES({$valSql})";
            $this->queue[] = $sql;

            return true;
        } else {
            return $this->tableNotEstablished();
        }
    }

    /**
     * Create an UPDATE SQL statement and add it to the work queue
     *
     * @param string                 $table      table
     * @param array                  $columns    array of 'column'=>'value' entries
     * @param string|\CriteriaElement $criteria   string where clause or object criteria
     * @param boolean                $quoteValue true to quote values, false if caller handles quoting
     *
     * @return boolean true if no errors, false if errors encountered
     */
    public function update($table, $columns, $criteria, $quoteValue = true)
    {
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            $where = '';
            if (is_scalar($criteria)) {
                $where = $criteria;
            } elseif (is_object($criteria)) {
                /** @var  \CriteriaCompo $criteria */
                $where = $criteria->renderWhere();
            }
            $colSql = '';
            foreach ($tableDef['columns'] as $col) {
                if (!isset($col['name']) || !is_string($col['name'])) {
                    trigger_error(
                        'Skipping malformed column definition in ' . __METHOD__ . ': ' . var_export($col, true),
                        E_USER_WARNING
                    );
                    continue;
                }

                $columnName = $col['name'];
                $comma = empty($colSql) ? '' : ', ';
                if (isset($columns[$columnName])) {
                    $colSql .= $comma . $this->quoteIdentifier($columnName) . ' = '
                        . ($quoteValue ? $this->db->quote($columns[$columnName]) : $columns[$columnName]);
                }
            }
            if ($colSql === '') {
                $this->lastError = 'No valid columns supplied for update';
                $this->lastErrNo = -1;
                return false;
            }
            $sql = "UPDATE {$this->quoteIdentifier($tableDef['name'])} SET {$colSql} {$where}";
            $this->queue[] = $sql;

            return true;
        } else {
            return $this->tableNotEstablished();
        }
    }

    /**
     * Add statement to remove all rows from a table to the work queue
     *
     * @param string $table table
     *
     * @return bool true if no errors, false if errors encountered
     */
    public function truncate($table)
    {
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            $this->queue[] = "TRUNCATE TABLE {$this->quoteIdentifier($tableDef['name'])}";
        } else {
            return $this->tableNotEstablished();
        }

        return true;
    }



    /**
     * return SQL to create the table
     *
     * This method does NOT modify the work queue
     *
     * @param string $table    table
     * @param bool   $prefixed true to return with table name prefixed
     *
     * @return string|false string SQL to create table, or false if errors encountered
     */
    protected function renderTableCreate($table, $prefixed = false)
    {
        if (isset($this->tables[$table])) {
            $tableDef = $this->tables[$table];
            if (
                !is_array($tableDef)
                || !isset($tableDef['columns'], $tableDef['options'])
                || !is_array($tableDef['columns'])
                || !is_string($tableDef['options'])
            ) {
                return false;
            }

            $tableName = $table;
            if ($prefixed && isset($tableDef['name']) && is_string($tableDef['name'])) {
                $tableName = $tableDef['name'];
            }
            $sql = "CREATE TABLE {$this->quoteIdentifier($tableName)} (";
            $firstComma = '';
            foreach ($tableDef['columns'] as $col) {
                if (
                    !is_array($col)
                    || !isset($col['name'], $col['attributes'])
                    || !is_string($col['name'])
                    || $col['name'] === ''
                    || !is_string($col['attributes'])
                    || $col['attributes'] === ''
                ) {
                    return false;
                }

                $sql .= "{$firstComma}\n    {$this->quoteIdentifier($col['name'])}  {$col['attributes']}";
                $firstComma = ',';
            }
            $keySql = '';
            $keys = isset($tableDef['keys']) && is_array($tableDef['keys']) ? $tableDef['keys'] : [];
            foreach ($keys as $keyName => $key) {
                if (!is_string($keyName) || !is_array($key) || !isset($key['columns']) || !is_string($key['columns'])) {
                    continue;
                }
                if ($keyName === 'PRIMARY') {
                    $keySql .= ",\n  PRIMARY KEY ({$key['columns']})";
                } else {
                    $unique = !empty($key['unique']) ? 'UNIQUE ' : '';
                    $keySql .= ",\n  {$unique}KEY {$this->quoteIdentifier($keyName)} ({$key['columns']})";
                }
            }
            $sql .= $keySql;
            $sql .= "\n) {$tableDef['options']}";

            return $sql;
        } else {
            return $this->tableNotEstablished();
        }
    }

    /**
     * execute an SQL statement
     *
     * @param string $sql   SQL statement to execute
     * @param bool   $force true to use force updates even in safe requests
     *
     * @return mixed result resource if no error,
     *               true if no error but no result
     *               false if error encountered.
     *               Any error message is in $this->lastError;
     */
    protected function execSql($sql, $force = false)
    {
        // execSql is internal to this class. Its only reads are the
        // INFORMATION_SCHEMA lookups in getTable*/getIndexes (plain SELECTs);
        // its only writes are the DDL rendered by executeQueue(). Route reads
        // through query() and writes/DDL through the cross-version write path
        // (exec() where available, else queryF()). $force keeps its "run even in
        // safe requests" meaning by always taking the write path. Unforced
        // writes honour the core's allowWebChanges (false during GET requests),
        // which exec()/queryF() do not check themselves.
        $isSelect = 0 === stripos(ltrim($sql), 'select');
        if (!$force && !$isSelect && property_exists($this->db, 'allowWebChanges') && !$this->db->allowWebChanges) {
            $this->lastError = 'Database updates are not allowed during a GET request';
            $this->lastErrNo = -1;
            return false;
        }
        if ($force || !$isSelect) {
            $result = self::executeWrite($this->db, $sql);
        } else {
            $result = $this->db->query($sql);
        }

        // Only a literal false signals failure here (query()/exec()/queryF()
        // return a result set or true on success); a truthiness check would
        // misread an int 0 result as an error.
        if (false === $result) {
            $this->lastError = $this->db->error();
            $this->lastErrNo = $this->db->errno();
        }

        return $result;
    }

    /**
     * fetch the next row of a result set
     *
     * @param \mysqli_result|bool $result as returned by query
     *
     * @return array|false|null array for a fetched row, null for no rows or
     *                          non-result queries, false if the query failed
     */
    protected function fetch($result)
    {
        // distinguish query failure (false) from other non-result values
        if ($result === false) {
            return false;
        }

        if (!$result instanceof \mysqli_result) {
            // e.g. true from execSql() on statements without a result set
            return null;
        }
        return $this->db->fetchArray($result);
    }

    /**
     * create default value clause for DDL
     *
     * @param string|null $default    the default value to be quoted
     * @param string|null $columnType COLUMN_TYPE of the column; when given, CURRENT_TIMESTAMP
     *                                is only treated as a function for TIMESTAMP and DATETIME
     *
     * @return string the correctly quoted default value
     */
    protected function quoteDefaultClause($default, $columnType = null)
    {
        // . (($column['COLUMN_DEFAULT'] === null) ? '' : " DEFAULT '" . $column['COLUMN_DEFAULT'] . "' ")
        // no default specified
        if (null === $default) {
            return '';
        }

        // functions should not be quoted
        // this section will need expanded when XOOPS minimum is no longer a mysql 5 version
        // Until mysql 8, only allowed function is CURRENT_TIMESTAMP
        // MariaDB reports it as current_timestamp(), and either may carry a precision
        // a string column can hold the literal text, so the column type decides
        // Render the canonical CURRENT_TIMESTAMP form (empty parentheses dropped) so a
        // Migrate comparison against a CURRENT_TIMESTAMP target does not churn on MariaDB
        $temporal = $columnType === null || preg_match('/^(timestamp|datetime)\b/i', $columnType) === 1;
        if ($temporal && preg_match('/^current_timestamp(?:\((\d*)\))?\z/i', $default, $matches)) {
            $precision = isset($matches[1]) && $matches[1] !== '' ? '(' . $matches[1] . ')' : '';
            return ' DEFAULT CURRENT_TIMESTAMP' . $precision . ' ';
        }

        // a bit value is an expression, not a text
        if ($columnType !== null && preg_match('/^bit\b/i', $columnType) === 1 && preg_match("/^b'[01]+'\z/", $default) === 1) {
            return ' DEFAULT ' . $default . ' ';
        }

        // surround default with quotes — escape embedded single quotes, and backslashes where the server reads them as escapes
        if (!$this->backslashIsPlain) {
            $default = str_replace('\\', '\\\\', $default);
        }

        return " DEFAULT '" . str_replace("'", "''", $default) . "' ";
    }

    /**
     * The default value of a column as MySQL reports it.
     *
     * MariaDB 10.2.7 and later report an SQL expression: a text comes with its quotes,
     * and a column without a default has the word NULL.
     *
     * @param string|null $default       COLUMN_DEFAULT of the information schema
     * @param string      $serverVersion result of VERSION()
     *
     * @return string|null null when the column has no default, or the default NULL
     */
    private function plainDefault($default, $serverVersion)
    {
        if (
            null === $default
            || preg_match('/(\d+\.\d+\.\d+)-MariaDB/i', $serverVersion, $version) !== 1
            || version_compare($version[1], '10.2.7', '<')
        ) {
            return $default;
        }
        if ('NULL' === $default) {
            return null;
        }
        if (preg_match("/^'(.*)'\z/s", $default, $text) !== 1) {
            return $default;
        }
        $escaped = array('0' => "\0", 'n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'Z' => "\x1a");

        return (string) preg_replace_callback(
            "/''|\\\\(.)/s",
            static function (array $found) use ($escaped) {
                return isset($found[1]) ? (isset($escaped[$found[1]]) ? $escaped[$found[1]] : $found[1]) : "'";
            },
            $text[1]
        );
    }

    /**
     * get table definition from INFORMATION_SCHEMA
     *
     * @param string $table table
     *
     * @return array|bool table definition array if table exists, true if table not defined, or
     *                    false on error. Error message in $this->lastError;
     */
    protected function getTable($table)
    {
        // errors describe this load only, so "missing" (true) has no error
        $this->lastError = '';
        $this->lastErrNo = 0;
        $tableDef = array();

        $sql  = 'SELECT TABLE_NAME, ENGINE, CHARACTER_SET_NAME ';
        $sql .= ' FROM `INFORMATION_SCHEMA`.`TABLES` t, ';
        $sql .= ' `INFORMATION_SCHEMA`.`COLLATIONS` c ';
        $sql .= ' WHERE t.TABLE_SCHEMA = ' . $this->db->quote($this->databaseName) . ' ';
        $sql .= ' AND t.TABLE_NAME = ' . $this->db->quote($this->name($table)) . ' ';
        $sql .= ' AND t.TABLE_COLLATION  = c.COLLATION_NAME ';

        $result = $this->execSql($sql);
        if (!$result) {
            return false;
        }
        $tableSchema = $this->fetch($result);
        if (empty($tableSchema)) {
            return true;
        }
        $tableDef['name'] = $tableSchema['TABLE_NAME'];
        $tableDef['options'] = 'ENGINE=' . $tableSchema['ENGINE'] . ' '
            . 'DEFAULT CHARSET=' . $tableSchema['CHARACTER_SET_NAME'];

        $sql  = 'SELECT c.*, VERSION() AS SERVER_VERSION, @@SESSION.sql_mode AS SERVER_SQL_MODE ';
        $sql .= ' FROM `INFORMATION_SCHEMA`.`COLUMNS` c ';
        $sql .= ' WHERE TABLE_SCHEMA = ' . $this->db->quote($this->databaseName) . ' ';
        $sql .= ' AND TABLE_NAME = ' . $this->db->quote($this->name($table)) . ' ';
        $sql .= ' ORDER BY `ORDINAL_POSITION` ';

        $result = $this->execSql($sql);
        if (!$result) {
            return false;
        }

        while ($column = $this->fetch($result)) {
            $sqlMode = $column['SERVER_SQL_MODE'] ?? null;
            $this->backslashIsPlain = is_string($sqlMode) && strpos($sqlMode, 'NO_BACKSLASH_ESCAPES') !== false;
            $attributes = ' ' . $column['COLUMN_TYPE'] . ' '
                . (($column['IS_NULLABLE'] === 'NO') ? ' NOT NULL ' : '')
                . $this->quoteDefaultClause(
                    $this->plainDefault(
                        is_scalar($column['COLUMN_DEFAULT']) ? (string) $column['COLUMN_DEFAULT'] : null,
                        is_string($column['SERVER_VERSION'] ?? null) ? $column['SERVER_VERSION'] : ''
                    ),
                    is_string($column['COLUMN_TYPE']) ? $column['COLUMN_TYPE'] : null
                )
                //. $column['EXTRA'];
                . trim(str_replace('DEFAULT_GENERATED', '', $column['EXTRA']));

            $columnDef = array(
                'name' => $column['COLUMN_NAME'],
                'attributes' => $attributes
            );

            $tableDef['columns'][] = $columnDef;
        };

        $sql  = 'SELECT `INDEX_NAME`, `SEQ_IN_INDEX`, `NON_UNIQUE`, ';
        $sql .= ' `COLUMN_NAME`, `SUB_PART` ';
        $sql .= ' FROM `INFORMATION_SCHEMA`.`STATISTICS` ';
        $sql .= ' WHERE TABLE_SCHEMA = ' . $this->db->quote($this->databaseName) . ' ';
        $sql .= ' AND TABLE_NAME = ' . $this->db->quote($this->name($table)) . ' ';
        $sql .= ' ORDER BY `INDEX_NAME`, `SEQ_IN_INDEX` ';

        $result = $this->execSql($sql);
        if (!$result) {
            return false;
        }

        $lastKey = '';
        $keyCols = '';
        $keyUnique = false;
        $tableDef['keys'] = [];
        while ($key = $this->fetch($result)) {
            $currentKey = $key['INDEX_NAME'];
            if (!is_string($currentKey)) {
                continue;
            }
            // a functional key part (MySQL 8.0.13+) has no COLUMN_NAME; dropping it
            // would misdescribe the index, so refuse the table instead
            if (!is_string($key['COLUMN_NAME'])) {
                $this->lastError = sprintf(
                    'Index %s on table %s has a functional key part, which is not supported',
                    $currentKey,
                    $this->name($table)
                );
                $this->lastErrNo = -1;
                return false;
            }

            if ($lastKey != $currentKey) {
                if (!empty($lastKey)) {
                    $tableDef['keys'][$lastKey] = [
                        'columns' => $keyCols,
                        'unique' => $keyUnique,
                    ];
                }
                $lastKey = $currentKey;
                $keyCols = $key['COLUMN_NAME'];
                if (!empty($key['SUB_PART'])) {
                    $keyCols .= ' (' . $key['SUB_PART'] . ')';
                }
                $keyUnique = !$key['NON_UNIQUE'];
            } else {
                $keyCols .= ', ' . $key['COLUMN_NAME'];
                if (!empty($key['SUB_PART'])) {
                    $keyCols .= ' (' . $key['SUB_PART'] . ')';
                }
            }
        };
        if (!empty($lastKey)) {
            $tableDef['keys'][$lastKey] = [
                'columns' => $keyCols,
                'unique' => $keyUnique,
            ];
        }

        return $tableDef;
    }

    /**
     * During processing, tables to be created are put in the queue as
     * an array('createtable' => tablename) since the definition is not
     * complete. This method will expand those references to the full
     * ddl to create the table.
     *
     * @return void
     */
    protected function expandQueue()
    {
        foreach ($this->queue as &$ddl) {
            if (is_array($ddl)) {
                if (isset($ddl['createtable'])) {
                    $ddl = $this->renderTableCreate($ddl['createtable'], true);
                }
            }
        }
    }

    /**
     * Return message from last error encountered
     *
     * @return string last error message
     */
    public function getLastError()
    {
        return $this->lastError;
    }

    /**
     * Return code from last error encountered
     *
     * @return int last error number
     */
    public function getLastErrNo()
    {
        return $this->lastErrNo;
    }

    /**
     * dumpTables - utility function to dump raw tables array
     *
     * @return array tables
     */
    public function dumpTables()
    {
        return $this->tables;
    }

    /**
     * dumpQueue - utility function to dump the work queue
     *
     * @return array work queue
     */
    public function dumpQueue()
    {
        $this->expandQueue();

        return $this->queue;
    }

    /**
     * addToQueue - utility function to add a statement to the work queue
     *
     * @param string $sql an SQL/DDL statement to add
     *
     * @return void
     */
    public function addToQueue($sql)
    {
        $this->queue[] = $sql;
    }

    /**
     * Set lastError as table not established
     *
     * @return false
     */
    protected function tableNotEstablished()
    {
        $this->lastError = _DB_XMF_TABLE_IS_NOT_DEFINED;
        $this->lastErrNo = -1;
        return false;
    }
}
