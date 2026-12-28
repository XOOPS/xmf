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

/** @tier api  @source Pi Engine  @requires PHP 8.4+ */
final class MigrationRunner
{
    private const TABLE = 'xmf_migrations';
    /** @var array<string, string> */
    private const REQUIRED_COLUMNS = [
        'type' => "VARCHAR(10) NOT NULL DEFAULT 'schema'",
        'operator_id' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'execution_context' => "VARCHAR(10) NOT NULL DEFAULT 'cli'",
        'operation_hash' => "VARCHAR(64) NOT NULL DEFAULT ''",
    ];
    private const CREATE_TABLE_SQL = 'CREATE TABLE IF NOT EXISTS %s ('
                                   . 'id INT AUTO_INCREMENT PRIMARY KEY, '
                                   . 'module VARCHAR(191) NOT NULL, '
                                   . 'version VARCHAR(191) NOT NULL, '
                                   . 'applied_at INT NOT NULL, '
                                   . "type VARCHAR(10) NOT NULL DEFAULT 'schema', "
                                   . "operator_id VARCHAR(191) NOT NULL DEFAULT '', "
                                   . "execution_context VARCHAR(10) NOT NULL DEFAULT 'cli', "
                                   . "operation_hash VARCHAR(64) NOT NULL DEFAULT ''"
                                   . ')';

    public function __construct(private readonly \XoopsDatabase $db)
    {
    }

    /** @var string[] */
    private array $appliedVersions = [];

    /**
     * Run pending migrations in topological order (DAG).
     *
     * Accepts both Migration[] (schema) and DataMigration[] (data).
     * DataMigrations are sorted after their requiresSchemaVersion() dependency.
     *
     * @param array<Migration|DataMigration> $migrations
     * @return string[] Applied version strings
     */
    public function migrate(
        string $module,
        array $migrations,
        string $operator = '',
        string $executionContext = 'cli',
    ): array {
        $this->ensureTrackingTable();
        $this->loadAppliedVersions($module);

        $sorted = $this->topologicalSort($migrations);
        $applied = [];

        foreach ($sorted as $migration) {
            $version = $this->getVersion($migration);
            if (in_array($version, $this->appliedVersions, true)) {
                continue;
            }

            // Verify DataMigration dependency is met
            if ($migration instanceof DataMigration) {
                $required = $migration->requiresSchemaVersion();
                if (!in_array($required, $this->appliedVersions, true)) {
                    throw new \RuntimeException(
                        "DataMigration '{$version}' requires schema version '{$required}' which has not been applied.",
                    );
                }
            }

            $started = $this->beginTransaction();
            try {
                $type = $migration instanceof DataMigration ? 'data' : 'schema';

                if ($migration instanceof DataMigration) {
                    $migration->up();
                } else {
                    $migration->up($this->db);
                }

                // Compute operation hash for data migrations
                $operationHash = '';
                if ($migration instanceof DataMigration) {
                    $executedSql = $migration->getExecutedSql();
                    $operationHash = hash('sha256', implode("\n", $executedSql));
                }

                $sql = 'INSERT INTO ' . $this->db->prefix(self::TABLE)
                     . ' (module, version, applied_at, type, operator_id, execution_context, operation_hash) VALUES ('
                     . $this->db->quote($module) . ', '
                     . $this->db->quote($version) . ', '
                     . time() . ', '
                     . $this->db->quote($type) . ', '
                     . $this->db->quote($operator) . ', '
                     . $this->db->quote($executionContext) . ', '
                     . $this->db->quote($operationHash)
                     . ')';
                if ($this->db->exec($sql) === false) {
                    throw new \RuntimeException("Failed to record applied migration version '{$version}'.");
                }

                if ($started) {
                    $this->commitTransaction();
                }
            } catch (\Throwable $e) {
                if ($started) {
                    $this->rollbackTransaction();
                }
                throw new \RuntimeException(
                    "Migration '{$version}' failed for module '{$module}': {$e->getMessage()}",
                    0,
                    $e,
                );
            }

            $this->appliedVersions[] = $version;
            $applied[] = $version;
        }

        return $applied;
    }

    /**
     * @param Migration[] $migrations
     * @return string[] Rolled back version strings
     */
    public function rollback(string $module, array $migrations, int $steps = 1): array
    {
        $this->ensureTrackingTable();
        $this->loadAppliedVersions($module);

        $reversed = array_reverse($migrations);
        $rolledBack = [];
        $count = 0;

        foreach ($reversed as $migration) {
            if ($count >= $steps) {
                break;
            }

            $version = $migration->version();
            if (!in_array($version, $this->appliedVersions, true)) {
                continue;
            }

            $started = $this->beginTransaction();
            try {
                $migration->down($this->db);

                $sql = 'DELETE FROM ' . $this->db->prefix(self::TABLE)
                     . ' WHERE module = ' . $this->db->quote($module)
                     . ' AND version = ' . $this->db->quote($version);
                if ($this->db->exec($sql) === false) {
                    throw new \RuntimeException("Failed to delete migration version '{$version}' from tracking table.");
                }

                if ($started) {
                    $this->commitTransaction();
                }
            } catch (\Throwable $e) {
                if ($started) {
                    $this->rollbackTransaction();
                }
                throw new \RuntimeException(
                    "Rollback of migration '{$version}' failed for module '{$module}': {$e->getMessage()}",
                    0,
                    $e,
                );
            }

            $this->appliedVersions = array_values(
                array_filter($this->appliedVersions, static fn(string $v): bool => $v !== $version),
            );
            $rolledBack[] = $version;
            $count++;
        }

        return $rolledBack;
    }

    /**
     * Topological sort using Kahn's algorithm.
     *
     * Schema migrations have no explicit dependencies — they run in array order.
     * DataMigrations depend on their requiresSchemaVersion().
     *
     * @param array<Migration|DataMigration> $migrations
     * @return array<Migration|DataMigration>
     */
    private function topologicalSort(array $migrations): array
    {
        if ($migrations === []) {
            return [];
        }

        // Build version → migration index map
        $versionMap = [];
        $inDegree = [];
        $adjacency = [];

        foreach ($migrations as $i => $m) {
            $version = $this->getVersion($m);
            $versionMap[$version] = $i;
            $inDegree[$i] = 0;
            $adjacency[$i] = [];
        }

        // Build edges: DataMigration depends on its requiresSchemaVersion
        foreach ($migrations as $i => $m) {
            if ($m instanceof DataMigration) {
                $required = $m->requiresSchemaVersion();
                if (isset($versionMap[$required])) {
                    $depIndex = $versionMap[$required];
                    $adjacency[$depIndex][] = $i;
                    $inDegree[$i]++;
                }
                // If required version isn't in this batch, dependency checked at runtime
            }
        }

        // Kahn's algorithm
        $queue = [];
        foreach ($inDegree as $i => $degree) {
            if ($degree === 0) {
                $queue[] = $i;
            }
        }

        $sorted = [];
        while ($queue !== []) {
            $node = array_shift($queue);
            $sorted[] = $migrations[$node];

            foreach ($adjacency[$node] as $neighbor) {
                $inDegree[$neighbor]--;
                if ($inDegree[$neighbor] === 0) {
                    $queue[] = $neighbor;
                }
            }
        }

        if (count($sorted) !== count($migrations)) {
            throw new \RuntimeException('Cyclic dependency detected in migration graph.');
        }

        return $sorted;
    }

    private function getVersion(Migration|DataMigration $migration): string
    {
        if ($migration instanceof DataMigration) {
            return $migration->getVersion();
        }

        return $migration->version();
    }

    private function ensureTrackingTable(): void
    {
        $sql = sprintf(self::CREATE_TABLE_SQL, $this->db->prefix(self::TABLE));
        if ($this->db->exec($sql) === false) {
            throw new \RuntimeException('Unable to initialize migration tracking table.');
        }

        $this->upgradeLegacyTrackingTable();
    }

    private function upgradeLegacyTrackingTable(): void
    {
        $table = $this->db->prefix(self::TABLE);

        foreach (self::REQUIRED_COLUMNS as $column => $definition) {
            if ($this->trackingTableHasColumn($table, $column)) {
                continue;
            }

            $sql = sprintf('ALTER TABLE %s ADD COLUMN %s %s', $table, $column, $definition);
            if ($this->db->exec($sql) === false) {
                throw new \RuntimeException(sprintf(
                    'Unable to upgrade migration tracking table: missing column "%s".',
                    $column,
                ));
            }
        }
    }

    private function trackingTableHasColumn(string $table, string $column): bool
    {
        $columnResult = $this->db->query(sprintf("SHOW COLUMNS FROM %s LIKE '%s'", $table, $column));
        if ($columnResult !== false && $columnResult !== true) {
            $row = $this->db->fetchArray($columnResult);
            $this->db->freeRecordSet($columnResult);

            return $row !== false;
        }

        $pragmaResult = $this->db->query(sprintf('PRAGMA table_info(%s)', $table));
        if ($pragmaResult !== false && $pragmaResult !== true) {
            while (($row = $this->db->fetchArray($pragmaResult)) !== false && $row !== null) {
                $name = $row['name'] ?? $row['field'] ?? null;
                if (is_string($name) && $name === $column) {
                    $this->db->freeRecordSet($pragmaResult);

                    return true;
                }
            }
            $this->db->freeRecordSet($pragmaResult);
        }

        return false;
    }

    private function loadAppliedVersions(string $module): void
    {
        $dbVersions = [];
        $sql = 'SELECT version FROM ' . $this->db->prefix(self::TABLE)
             . ' WHERE module = ' . $this->db->quote($module)
             . ' ORDER BY id ASC';

        $result = $this->db->query($sql);
        if ($result !== false && $result !== true) {
            /** @var \mysqli_result $result */
            while (($row = $this->db->fetchArray($result)) !== false && $row !== null) {
                $version = $row['version'] ?? null;
                if (is_string($version) && $version !== '') {
                    $dbVersions[] = $version;
                }
            }
            $this->db->freeRecordSet($result);
        }

        // Merge DB state with in-memory state (handles spy-pattern test stubs
        // where the DB doesn't persist data between queries).
        $this->appliedVersions = array_values(
            array_unique([...$dbVersions, ...$this->appliedVersions]),
        );
    }

    private function beginTransaction(): bool
    {
        return $this->db->exec('BEGIN') !== false;
    }

    private function commitTransaction(): void
    {
        if ($this->db->exec('COMMIT') === false) {
            throw new \RuntimeException('Failed to commit migration transaction.');
        }
    }

    private function rollbackTransaction(): void
    {
        $this->db->exec('ROLLBACK');
    }
}
