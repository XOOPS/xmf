<?php

declare(strict_types=1);

namespace Xmf\Test\Database;

use PHPUnit\Framework\TestCase;
use Xmf\Database\Migration;

final class MigrationTest extends TestCase
{
    public function testCreateTable(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();

        $migration = new class extends Migration {
            public function up(\XoopsDatabase $db): void
            {
                $this->createTable($db, 'test_items', [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'title' => 'VARCHAR(255) NOT NULL',
                ]);
            }

            public function down(\XoopsDatabase $db): void
            {
            }

            public function version(): string
            {
                return '1.0.0';
            }

            // Expose protected method for testing
            public function testCreateTable(\XoopsDatabase $db, string $table, array $columns): void
            {
                $this->createTable($db, $table, $columns);
            }

            public function testAddColumn(\XoopsDatabase $db, string $table, string $column, string $def): void
            {
                $this->addColumn($db, $table, $column, $def);
            }

            public function testDropColumn(\XoopsDatabase $db, string $table, string $column): void
            {
                $this->dropColumn($db, $table, $column);
            }

            public function testAddIndex(\XoopsDatabase $db, string $table, string $name, array $cols): void
            {
                $this->addIndex($db, $table, $name, $cols);
            }
        };

        $migration->testCreateTable($db, 'test', ['id' => 'INT', 'name' => 'VARCHAR(255)']);
        $queries = $db->getQueryLog();
        $lastQuery = end($queries);
        $this->assertStringContainsString('CREATE TABLE', $lastQuery);

        $migration->testAddColumn($db, 'test', 'email', 'VARCHAR(255)');
        $lastQuery = end($db->getQueryLog());
        $this->assertStringContainsString('ADD COLUMN', $lastQuery);

        $migration->testDropColumn($db, 'test', 'email');
        $lastQuery = end($db->getQueryLog());
        $this->assertStringContainsString('DROP COLUMN', $lastQuery);

        $migration->testAddIndex($db, 'test', 'idx_name', ['name']);
        $lastQuery = end($db->getQueryLog());
        $this->assertStringContainsString('CREATE INDEX', $lastQuery);
    }

    public function testVersion(): void
    {
        $migration = new class extends Migration {
            public function up(\XoopsDatabase $db): void
            {
            }

            public function down(\XoopsDatabase $db): void
            {
            }

            public function version(): string
            {
                return '2.0.0';
            }
        };

        $this->assertSame('2.0.0', $migration->version());
    }
}
