<?php

/**
 * PHPStan stub for XOOPS database classes
 */

class XoopsDatabase
{
    /** @var bool false during GET requests: unforced writes are refused */
    public $allowWebChanges = false;

    /**
     * @param string $sql
     * @return \mysqli_result|bool
     */
    public function query($sql) {}

    /**
     * @param string $sql
     * @return \mysqli_result|bool
     */
    public function queryF($sql) {}

    /**
     * @param string $sql
     * @return bool
     */
    public function exec($sql) {} // NOSONAR type stub: $sql documents the signature PHPStan resolves; the body is intentionally empty

    /**
     * @param string $table
     * @return string
     */
    public function prefix($table = '') {}

    /**
     * @param \mysqli_result $result
     * @return array|false
     */
    public function fetchArray($result)
    {
        return $result->fetch_assoc() ?? false;
    }

    /**
     * @param \mysqli_result $result
     * @return array|false
     */
    public function fetchRow($result)
    {
        return $result->fetch_row() ?? false;
    }

    /**
     * @return int
     */
    public function getInsertId() {}

    /**
     * @return int
     */
    public function getAffectedRows() {}

    /**
     * @param \mysqli_result $result
     * @return void
     */
    public function freeRecordSet($result) {}

    /**
     * @param string $str
     * @return string
     */
    public function quoteString($str) {}

    /**
     * @param string $str
     * @return string
     */
    public function quote($str) {}

    /**
     * @param string $sql
     * @return bool
     */
    public function exec($sql) {}

    /**
     * @return string
     */
    public function error() {}

    /**
     * @return int
     */
    public function errno() {}
}

abstract class XoopsMySQLDatabase extends XoopsDatabase
{
    /**
     * @param mixed $result
     * @return bool
     * @phpstan-assert-if-true \mysqli_result $result
     */
    public function isResultSet($result) {}
}

class XoopsDatabaseFactory
{
    /**
     * @return XoopsDatabase
     */
    public static function getDatabaseConnection() { return new XoopsDatabase(); }
}
