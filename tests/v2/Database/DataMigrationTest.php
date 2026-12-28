<?php

declare(strict_types=1);

namespace Xmf\Test\Database;

use PHPUnit\Framework\TestCase;
use Xmf\Database\DataMigration;
use XoopsSqliteDatabase;

final class DataMigrationTest extends TestCase
{
    private function createMigration(\XoopsDatabase $db): DataMigration
    {
        return new class ($db) extends DataMigration {
            public function getDescription(): string
            {
                return 'Backfill category slugs';
            }

            public function requiresSchemaVersion(): string
            {
                return '1.0.0';
            }

            public function getVersion(): string
            {
                return 'data-2026.03.04-backfill-slugs';
            }

            public function isReversible(): bool
            {
                return false;
            }

            public function up(): void
            {
                $this->exec("UPDATE categories SET slug = 'test' WHERE slug = ''");
                $this->exec("UPDATE categories SET slug = 'foo' WHERE slug IS NULL");
            }

            public function down(): void
            {
                // Not reversible
            }
        };
    }

    private function createReversibleMigration(\XoopsDatabase $db): DataMigration
    {
        return new class ($db) extends DataMigration {
            public function getDescription(): string
            {
                return 'Normalize phone numbers';
            }

            public function requiresSchemaVersion(): string
            {
                return '1.0.0';
            }

            public function getVersion(): string
            {
                return 'data-2026.03.04-normalize-phones';
            }

            public function isReversible(): bool
            {
                return true;
            }

            public function up(): void
            {
                $this->exec("UPDATE contacts SET phone = '+60123' WHERE id = 1");
            }

            public function down(): void
            {
                $this->exec("UPDATE contacts SET phone = '060-123' WHERE id = 1");
            }
        };
    }

    public function testAbstractMethodsReturnExpectedValues(): void
    {
        $db = XoopsSqliteDatabase::create();
        $migration = $this->createMigration($db);

        $this->assertSame('Backfill category slugs', $migration->getDescription());
        $this->assertSame('1.0.0', $migration->requiresSchemaVersion());
        $this->assertSame('data-2026.03.04-backfill-slugs', $migration->getVersion());
        $this->assertFalse($migration->isReversible());
    }

    public function testExecCapturesSql(): void
    {
        $db = XoopsSqliteDatabase::create();
        $db->exec("CREATE TABLE categories (id INTEGER PRIMARY KEY, slug TEXT DEFAULT '')");

        $migration = $this->createMigration($db);
        $this->assertSame([], $migration->getExecutedSql());

        $migration->up();

        $sql = $migration->getExecutedSql();
        $this->assertCount(2, $sql);
        $this->assertSame("UPDATE categories SET slug = 'test' WHERE slug = ''", $sql[0]);
        $this->assertSame("UPDATE categories SET slug = 'foo' WHERE slug IS NULL", $sql[1]);
    }

    public function testReversibleMigrationFlag(): void
    {
        $db = XoopsSqliteDatabase::create();
        $reversible = $this->createReversibleMigration($db);

        $this->assertTrue($reversible->isReversible());
        $this->assertSame('data-2026.03.04-normalize-phones', $reversible->getVersion());
    }

    public function testGetExecutedSqlStartsEmpty(): void
    {
        $db = XoopsSqliteDatabase::create();
        $migration = $this->createMigration($db);
        $this->assertSame([], $migration->getExecutedSql());
    }

    public function testVersionFormat(): void
    {
        $db = XoopsSqliteDatabase::create();
        $migration = $this->createMigration($db);

        // Version should start with 'data-' prefix for data migrations
        $this->assertStringStartsWith('data-', $migration->getVersion());
    }
}
