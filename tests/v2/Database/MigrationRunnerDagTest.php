<?php

declare(strict_types=1);

namespace Xmf\Test\Database;

use PHPUnit\Framework\TestCase;
use Xmf\Database\DataMigration;
use Xmf\Database\Migration;
use Xmf\Database\MigrationRunner;
use XoopsSqliteDatabase;

final class MigrationRunnerDagTest extends TestCase
{
    private XoopsSqliteDatabase $db;
    private MigrationRunner $runner;

    protected function setUp(): void
    {
        $this->db = XoopsSqliteDatabase::create();
        \XoopsDatabaseFactory::setDatabaseConnection($this->db);
        $this->runner = new MigrationRunner($this->db);
    }

    private function createSchemaMigration(string $version, string $tableName = 'test_table'): Migration
    {
        return new class ($version, $tableName) extends Migration {
            public function __construct(
                private readonly string $ver,
                private readonly string $tableName,
            ) {
            }

            public function up(\XoopsDatabase $db): void
            {
                $db->exec("CREATE TABLE IF NOT EXISTS {$this->tableName} (id INTEGER PRIMARY KEY)");
            }

            public function down(\XoopsDatabase $db): void
            {
                $db->exec("DROP TABLE IF EXISTS {$this->tableName}");
            }

            public function version(): string
            {
                return $this->ver;
            }
        };
    }

    private function createDataMigration(
        string $version,
        string $requiresSchema,
        bool $reversible = false,
    ): DataMigration {
        return new class ($this->db, $version, $requiresSchema, $reversible) extends DataMigration {
            public function __construct(
                \XoopsDatabase $db,
                private readonly string $ver,
                private readonly string $schema,
                private readonly bool $rev,
            ) {
                parent::__construct($db);
            }

            public function getDescription(): string
            {
                return "Data migration {$this->ver}";
            }

            public function requiresSchemaVersion(): string
            {
                return $this->schema;
            }

            public function getVersion(): string
            {
                return $this->ver;
            }

            public function isReversible(): bool
            {
                return $this->rev;
            }

            public function up(): void
            {
                $this->exec("SELECT 1 /* data migration {$this->ver} */");
            }

            public function down(): void
            {
            }
        };
    }

    public function testSchemaDependencyMetDataMigrationExecutes(): void
    {
        $schema = $this->createSchemaMigration('1.0.0', 'dag_test1');
        $data = $this->createDataMigration('data-backfill-1', '1.0.0');

        $applied = $this->runner->migrate('testmod', [$schema, $data]);

        $this->assertCount(2, $applied);
        $this->assertSame('1.0.0', $applied[0]);
        $this->assertSame('data-backfill-1', $applied[1]);
    }

    public function testSchemaDependencyUnmetThrowsError(): void
    {
        // Only provide data migration, no schema migration — dependency unmet
        $data = $this->createDataMigration('data-backfill-1', '1.0.0');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("requires schema version '1.0.0'");
        $this->runner->migrate('testmod', [$data]);
    }

    public function testMixedGraphCorrectTopologicalOrder(): void
    {
        $schema1 = $this->createSchemaMigration('1.0.0', 'dag_t1');
        $schema2 = $this->createSchemaMigration('2.0.0', 'dag_t2');
        $data1 = $this->createDataMigration('data-after-1', '1.0.0');
        $data2 = $this->createDataMigration('data-after-2', '2.0.0');

        // Pass in mixed order
        $applied = $this->runner->migrate('testmod', [$data2, $schema2, $data1, $schema1]);

        // Schema migrations must come before their dependent data migrations
        $pos1 = array_search('1.0.0', $applied, true);
        $pos2 = array_search('2.0.0', $applied, true);
        $posD1 = array_search('data-after-1', $applied, true);
        $posD2 = array_search('data-after-2', $applied, true);

        $this->assertNotFalse($pos1);
        $this->assertNotFalse($posD1);
        $this->assertNotFalse($pos2);
        $this->assertNotFalse($posD2);
        $this->assertLessThan($posD1, $pos1, '1.0.0 must be applied before data-after-1');
        $this->assertLessThan($posD2, $pos2, '2.0.0 must be applied before data-after-2');
    }

    public function testOperatorAndContextStored(): void
    {
        $schema = $this->createSchemaMigration('1.0.0', 'op_test');

        $this->runner->migrate('testmod', [$schema], operator: 'ci-bot', executionContext: 'cli');

        // Verify stored in tracking table
        $sql = 'SELECT operator_id, execution_context FROM ' . $this->db->prefix('xmf_migrations')
             . " WHERE version = '1.0.0'";
        $result = $this->db->query($sql);
        $row = $this->db->fetchArray($result);

        $this->assertNotFalse($row);
        $this->assertSame('ci-bot', $row['operator_id']);
        $this->assertSame('cli', $row['execution_context']);
    }

    public function testOperationHashStoredForDataMigration(): void
    {
        $schema = $this->createSchemaMigration('1.0.0', 'hash_test');
        $data = $this->createDataMigration('data-hash-1', '1.0.0');

        $this->runner->migrate('testmod', [$schema, $data]);

        // Verify hash stored
        $sql = 'SELECT operation_hash, type FROM ' . $this->db->prefix('xmf_migrations')
             . " WHERE version = 'data-hash-1'";
        $result = $this->db->query($sql);
        $row = $this->db->fetchArray($result);

        $this->assertNotFalse($row);
        $this->assertSame('data', $row['type']);
        $this->assertNotEmpty($row['operation_hash']);
        // Hash should be SHA256 (64 chars)
        $this->assertSame(64, strlen($row['operation_hash']));
    }

    public function testSchemaTypeStored(): void
    {
        $schema = $this->createSchemaMigration('1.0.0', 'type_test');

        $this->runner->migrate('testmod', [$schema]);

        $sql = 'SELECT type FROM ' . $this->db->prefix('xmf_migrations')
             . " WHERE version = '1.0.0'";
        $result = $this->db->query($sql);
        $row = $this->db->fetchArray($result);

        $this->assertNotFalse($row);
        $this->assertSame('schema', $row['type']);
    }

    public function testBackwardCompatibleMigrateSignature(): void
    {
        // Old-style call with just module + migrations (no operator/context)
        $schema = $this->createSchemaMigration('1.0.0', 'compat_test');
        $applied = $this->runner->migrate('testmod', [$schema]);

        $this->assertCount(1, $applied);
    }

    public function testLegacyTrackingTableIsUpgradedBeforeRecordingMigration(): void
    {
        $table = $this->db->prefix('xmf_migrations');
        $this->db->exec('DROP TABLE IF EXISTS ' . $table);
        $this->db->exec(
            'CREATE TABLE ' . $table . ' ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'module VARCHAR(191) NOT NULL, '
            . 'version VARCHAR(191) NOT NULL, '
            . 'applied_at INT NOT NULL'
            . ')'
        );

        $schema = $this->createSchemaMigration('1.0.0', 'legacy_upgrade_test');
        $applied = $this->runner->migrate('testmod', [$schema], operator: 'admin', executionContext: 'web');

        $this->assertSame(['1.0.0'], $applied);

        $result = $this->db->query('PRAGMA table_info(' . $table . ')');
        $columns = [];
        while (($row = $this->db->fetchArray($result)) !== false && $row !== null) {
            $columns[] = $row['name'];
        }
        $this->db->freeRecordSet($result);

        $this->assertContains('type', $columns);
        $this->assertContains('operator_id', $columns);
        $this->assertContains('execution_context', $columns);
        $this->assertContains('operation_hash', $columns);

        $sql = 'SELECT type, operator_id, execution_context FROM ' . $table
             . " WHERE version = '1.0.0'";
        $result = $this->db->query($sql);
        $row = $this->db->fetchArray($result);

        $this->assertNotFalse($row);
        $this->assertSame('schema', $row['type']);
        $this->assertSame('admin', $row['operator_id']);
        $this->assertSame('web', $row['execution_context']);
    }

    public function testSkipsAlreadyApplied(): void
    {
        $schema = $this->createSchemaMigration('1.0.0', 'skip_test');
        $data = $this->createDataMigration('data-1', '1.0.0');

        $this->runner->migrate('testmod', [$schema, $data]);
        $applied = $this->runner->migrate('testmod', [$schema, $data]);

        $this->assertCount(0, $applied);
    }
}
