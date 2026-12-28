<?php

declare(strict_types=1);

namespace Xmf\Test\Database;

use PHPUnit\Framework\TestCase;
use Xmf\Database\Migration;
use Xmf\Database\MigrationRunner;
use XoopsSqliteDatabase;

final class MigrationRunnerTest extends TestCase
{
    private MigrationRunner $runner;
    /** @var Migration[] */
    private array $migrations;

    protected function setUp(): void
    {
        $db = XoopsSqliteDatabase::create();
        \XoopsDatabaseFactory::setDatabaseConnection($db);
        $this->runner = new MigrationRunner($db);

        $this->migrations = [
            new class extends Migration {
                public function up(\XoopsDatabase $db): void
                {
                    $db->exec('CREATE TABLE test_v1 (id INT)');
                }

                public function down(\XoopsDatabase $db): void
                {
                    $db->exec('DROP TABLE test_v1');
                }

                public function version(): string
                {
                    return '1.0.0';
                }
            },
            new class extends Migration {
                public function up(\XoopsDatabase $db): void
                {
                    $db->exec('CREATE TABLE test_v2 (id INT)');
                }

                public function down(\XoopsDatabase $db): void
                {
                    $db->exec('DROP TABLE test_v2');
                }

                public function version(): string
                {
                    return '2.0.0';
                }
            },
        ];
    }

    public function testMigrate(): void
    {
        $applied = $this->runner->migrate('testmod', $this->migrations);
        $this->assertCount(2, $applied);
        $this->assertContains('1.0.0', $applied);
        $this->assertContains('2.0.0', $applied);
    }

    public function testMigrateSkipsAlreadyApplied(): void
    {
        $this->runner->migrate('testmod', $this->migrations);
        $applied = $this->runner->migrate('testmod', $this->migrations);
        $this->assertCount(0, $applied);
    }

    public function testRollback(): void
    {
        $this->runner->migrate('testmod', $this->migrations);
        $rolled = $this->runner->rollback('testmod', $this->migrations, 1);
        $this->assertCount(1, $rolled);
        $this->assertContains('2.0.0', $rolled);
    }

    public function testRollbackMultiple(): void
    {
        $this->runner->migrate('testmod', $this->migrations);
        $rolled = $this->runner->rollback('testmod', $this->migrations, 2);
        $this->assertCount(2, $rolled);
    }
}
