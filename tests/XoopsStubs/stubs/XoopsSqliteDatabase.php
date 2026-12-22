<?php
declare(strict_types=1);

/**
 * SQLite-backed XoopsDatabase for integration testing.
 *
 * Unlike the spy-pattern XoopsDatabase in xoops_bootstrap.php, this class
 * executes real SQL against an in-memory SQLite database. Use it for:
 *
 * - Wave 3+ integration tests (QueryBuilder::execute(), Repository::save())
 * - Transaction testing (BEGIN/COMMIT/ROLLBACK)
 * - Constraint violation detection (NOT NULL, UNIQUE, FK)
 *
 * Limitations:
 * - MySQL-specific syntax (backticks, AUTO_INCREMENT) is shimmed automatically
 * - No stored procedures, triggers, or views
 * - No SAVEPOINT (nested transactions) — flat transactions only
 *
 * Usage in tests:
 *   $db = XoopsSqliteDatabase::create();
 *   $db->exec("CREATE TABLE xoops_articles (id INTEGER PRIMARY KEY, title TEXT NOT NULL)");
 *   XoopsDatabaseFactory::setDatabaseConnection($db);
 *
 * @see tests/stubs/xoops_bootstrap.php for the spy-pattern alternative
 */
class XoopsSqliteDatabase extends XoopsDatabase
{
    private \PDO $pdo;
    private string $prefix = 'xoops';
    private bool $inTransaction = false;

    /** @var string[] */
    private array $queryLog = [];

    private int $lastInsertId = 0;
    private int $affectedRows = 0;

    /** @var array<int, array<int, array<string, mixed>>> result sets keyed by internal ID */
    private array $resultSets = [];
    private int $resultCounter = 0;

    /** @var array<int, int> cursor position per result set */
    private array $cursors = [];

    private function __construct(\PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        // Enable FK constraints (off by default in SQLite)
        $this->pdo->exec('PRAGMA foreign_keys = ON');
    }

    /**
     * Factory: create an in-memory SQLite database.
     */
    public static function create(string $prefix = 'xoops'): self
    {
        $instance = new self(new \PDO('sqlite::memory:'));
        $instance->prefix = $prefix;
        return $instance;
    }

    /**
     * Factory: create from a file-backed SQLite database (for persistent test data).
     */
    public static function createFromFile(string $path, string $prefix = 'xoops'): self
    {
        $instance = new self(new \PDO("sqlite:{$path}"));
        $instance->prefix = $prefix;
        return $instance;
    }

    /**
     * Direct PDO access for test setup (CREATE TABLE, etc.)
     */
    public function getPdo(): \PDO
    {
        return $this->pdo;
    }

    /**
     * Execute DDL or setup SQL directly (convenience for tests).
     */
    public function exec(string $sql): int|false
    {
        $sql = $this->shimMySqlToSqlite($sql);
        $this->queryLog[] = $sql;
        $result = $this->pdo->exec($sql);

        // Track insert ID and affected rows for DML statements
        $lastId = $this->pdo->lastInsertId();
        if ($lastId !== false && $lastId !== '0') {
            $this->lastInsertId = (int) $lastId;
        }
        if ($result !== false) {
            $this->affectedRows = $result;
        }

        return $result;
    }

    // ─── XoopsDatabase interface ────────────────────────────────────────────

    public function prefix(string $table = ''): string
    {
        return $table !== '' ? "{$this->prefix}_{$table}" : $this->prefix;
    }

    /**
     * Execute a query. Returns a result-set ID (int) for SELECT, or bool for DML/DDL.
     * The int result-set ID can be passed to fetchArray()/fetchRow()/freeRecordSet().
     *
     * @return int|bool  int result-set ID for SELECTs, true for successful DML, false on error
     */
    public function query(string $sql): int|bool
    {
        $sql = $this->shimMySqlToSqlite($sql);
        $this->queryLog[] = $sql;

        // Transaction control
        $upper = strtoupper(trim($sql));
        if ($upper === 'BEGIN' || $upper === 'START TRANSACTION') {
            return $this->beginTransaction();
        }
        if ($upper === 'COMMIT') {
            return $this->commit();
        }
        if ($upper === 'ROLLBACK') {
            return $this->rollback();
        }

        try {
            $stmt = $this->pdo->query($sql);
        } catch (\PDOException $e) {
            return false;
        }

        if ($stmt === false) {
            return false;
        }

        // SELECT-like queries return fetchable result sets
        if ($stmt->columnCount() > 0) {
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $id = ++$this->resultCounter;
            $this->resultSets[$id] = $rows;
            $this->cursors[$id] = 0;
            return $id;
        }

        // DML: track affected rows and insert ID
        $this->affectedRows = $stmt->rowCount();
        $lastId = $this->pdo->lastInsertId();
        if ($lastId !== false && $lastId !== '0') {
            $this->lastInsertId = (int) $lastId;
        }

        return true;
    }

    public function queryF(string $sql): int|bool
    {
        return $this->query($sql);
    }

    /**
     * Fetch next row as associative array.
     *
     * Returns false when no more rows — matches real XOOPS behavior.
     * Use `!== false` in while loops, never `!== null`.
     *
     * @param int $result  Result-set ID from query()
     * @return array<string, mixed>|false
     */
    public function fetchArray($result): array|false
    {
        if (!is_int($result) || !isset($this->resultSets[$result])) {
            return false;
        }
        $cursor = $this->cursors[$result];
        if (!isset($this->resultSets[$result][$cursor])) {
            return false;
        }
        $this->cursors[$result]++;
        return $this->resultSets[$result][$cursor];
    }

    /**
     * Fetch next row as numeric array.
     *
     * @param int $result  Result-set ID from query()
     * @return array<int, mixed>|false
     */
    public function fetchRow($result): array|false
    {
        $row = $this->fetchArray($result);
        return $row !== false ? array_values($row) : false;
    }

    /**
     * Free a result set.
     *
     * @param int $result  Result-set ID from query()
     */
    public function freeRecordSet($result): void
    {
        if (is_int($result)) {
            unset($this->resultSets[$result], $this->cursors[$result]);
        }
    }

    public function getInsertId(): int
    {
        return $this->lastInsertId;
    }

    public function getAffectedRows(): int
    {
        return $this->affectedRows;
    }

    public function quoteString(string $str): string
    {
        return $this->pdo->quote($str);
    }

    public function quote(string $str): string
    {
        return $this->quoteString($str);
    }

    public function error(): string
    {
        $info = $this->pdo->errorInfo();
        return $info[2] ?? '';
    }

    public function errno(): int
    {
        return (int) ($this->pdo->errorCode() ?? 0);
    }

    // ─── Transaction support ────────────────────────────────────────────────

    private function beginTransaction(): bool
    {
        if ($this->inTransaction) {
            return false; // No nested transactions
        }
        $this->inTransaction = true;
        return $this->pdo->beginTransaction();
    }

    private function commit(): bool
    {
        if (!$this->inTransaction) {
            return false;
        }
        $this->inTransaction = false;
        return $this->pdo->commit();
    }

    private function rollback(): bool
    {
        if (!$this->inTransaction) {
            return false;
        }
        $this->inTransaction = false;
        return $this->pdo->rollBack();
    }

    public function isInTransaction(): bool
    {
        return $this->inTransaction;
    }

    // ─── MySQL → SQLite dialect shim ────────────────────────────────────────

    /**
     * Translate common MySQL-isms to SQLite equivalents.
     *
     * Handles:
     * - Backtick quoting → removed (SQLite uses double-quotes or bare identifiers)
     * - AUTO_INCREMENT → AUTOINCREMENT (only on INTEGER PRIMARY KEY)
     * - ENGINE=InnoDB, CHARSET=utf8, COLLATE=... → stripped
     * - INT(11), VARCHAR(255) → INTEGER, TEXT
     * - UNSIGNED → stripped
     * - IF NOT EXISTS → preserved (SQLite supports it)
     * - LIMIT x,y → LIMIT y OFFSET x
     */
    private function shimMySqlToSqlite(string $sql): string
    {
        // Remove backtick quoting
        $sql = str_replace('`', '', $sql);

        // AUTO_INCREMENT → AUTOINCREMENT
        $sql = preg_replace('/\bAUTO_INCREMENT\b/i', 'AUTOINCREMENT', $sql);

        // Strip ENGINE=..., DEFAULT CHARSET=..., COLLATE=...
        $sql = preg_replace('/\s+ENGINE\s*=\s*\w+/i', '', $sql);
        $sql = preg_replace('/\s+DEFAULT\s+CHARSET\s*=\s*\w+/i', '', $sql);
        $sql = preg_replace('/\s+COLLATE\s*=?\s*\w+/i', '', $sql);
        $sql = preg_replace('/\s+CHARACTER\s+SET\s+\w+/i', '', $sql);

        // INT(N) → INTEGER, TINYINT(N) → INTEGER, SMALLINT(N) → INTEGER
        $sql = preg_replace('/\b(TINY|SMALL|MEDIUM|BIG)?INT\(\d+\)/i', 'INTEGER', $sql);

        // Bare INT/TINYINT/SMALLINT/MEDIUMINT/BIGINT (without size) → INTEGER
        $sql = preg_replace('/\b(TINY|SMALL|MEDIUM|BIG)?INT\b/i', 'INTEGER', $sql);

        // VARCHAR(N) → TEXT, CHAR(N) → TEXT
        $sql = preg_replace('/\b(VAR)?CHAR\(\d+\)/i', 'TEXT', $sql);

        // UNSIGNED → strip
        $sql = preg_replace('/\bUNSIGNED\b/i', '', $sql);

        // ENUM(...) → TEXT
        $sql = preg_replace('/\bENUM\s*\([^)]+\)/i', 'TEXT', $sql);

        // DATETIME, TIMESTAMP → TEXT (SQLite stores as text)
        $sql = preg_replace('/\b(DATETIME|TIMESTAMP)\b/i', 'TEXT', $sql);

        // DOUBLE, FLOAT, DECIMAL(M,D) → REAL
        $sql = preg_replace('/\b(DOUBLE|FLOAT)\b/i', 'REAL', $sql);
        $sql = preg_replace('/\bDECIMAL\(\d+,\s*\d+\)/i', 'REAL', $sql);

        // MySQL LIMIT offset,count → SQLite LIMIT count OFFSET offset
        $sql = preg_replace_callback(
            '/\bLIMIT\s+(\d+)\s*,\s*(\d+)/i',
            fn(array $m) => "LIMIT {$m[2]} OFFSET {$m[1]}",
            $sql
        );

        // Reorder AUTOINCREMENT to after PRIMARY KEY (SQLite requires this exact order)
        $sql = preg_replace('/\bAUTOINCREMENT\s+PRIMARY\s+KEY\b/i', 'PRIMARY KEY AUTOINCREMENT', $sql);

        // Handle separated AUTO_INCREMENT + table-level PRIMARY KEY:
        //   `id INTEGER NOT NULL AUTOINCREMENT, ... PRIMARY KEY (id)`
        // → `id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT, ...`
        $sql = preg_replace_callback(
            '/(\b(\w+)\s+INTEGER\b[^,]*?)\s+AUTOINCREMENT\b([^,]*),(.*),\s*PRIMARY\s+KEY\s*\(\s*\2\s*\)/si',
            static fn(array $m) => "{$m[1]} PRIMARY KEY AUTOINCREMENT{$m[3]},{$m[4]}",
            $sql
        );

        // Clean up extra whitespace
        $sql = preg_replace('/\s+/', ' ', $sql);

        return trim($sql);
    }

    // ─── Test helpers ───────────────────────────────────────────────────────

    /** @return string[] */
    public function getQueryLog(): array
    {
        return $this->queryLog;
    }

    public function clearQueryLog(): void
    {
        $this->queryLog = [];
    }

    /**
     * Get all table names in the database.
     * @return string[]
     */
    public function getTableNames(): array
    {
        $stmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    /**
     * Convenience: create a typical XOOPS module table for testing.
     *
     * @param string $tableName  Without prefix (e.g., 'articles')
     * @param array<string, string> $columns  column_name => SQLite type definition
     * @param string $primaryKey  Column name of primary key
     */
    public function createTestTable(string $tableName, array $columns, string $primaryKey = 'id'): void
    {
        $colDefs = [];
        foreach ($columns as $name => $type) {
            if ($name === $primaryKey) {
                $colDefs[] = "{$name} INTEGER PRIMARY KEY AUTOINCREMENT";
            } else {
                $colDefs[] = "{$name} {$type}";
            }
        }
        $fullTable = $this->prefix($tableName);
        $sql = "CREATE TABLE IF NOT EXISTS {$fullTable} (" . implode(', ', $colDefs) . ")";
        $this->exec($sql);
    }

    /**
     * Set the insert ID manually (for compatibility with spy-pattern tests).
     */
    public function setInsertId(int $id): void
    {
        $this->lastInsertId = $id;
    }

    /**
     * Set affected rows manually (for compatibility with spy-pattern tests).
     */
    public function setAffectedRows(int $count): void
    {
        $this->affectedRows = $count;
    }
}
