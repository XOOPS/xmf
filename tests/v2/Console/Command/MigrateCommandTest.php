<?php

declare(strict_types=1);

namespace Xmf\Test\Console\Command;

use PHPUnit\Framework\TestCase;
use Xmf\Console\Command\MigrateCommand;
use Xmf\Console\Input;
use Xmf\Console\Output;
use Xmf\Database\Migration;
use Xmf\Database\MigrationRunner;
use XoopsSqliteDatabase;

final class MigrateCommandTest extends TestCase
{
    private XoopsSqliteDatabase $db;
    private MigrationRunner $runner;

    protected function setUp(): void
    {
        $this->db = XoopsSqliteDatabase::create();
        \XoopsDatabaseFactory::setDatabaseConnection($this->db);
        $this->runner = new MigrationRunner($this->db);
    }

    private function createCommand(?callable $resolver = null): MigrateCommand
    {
        $resolver ??= fn(string $module): array => [
            new class extends Migration {
                public function up(\XoopsDatabase $db): void
                {
                    $db->exec('CREATE TABLE IF NOT EXISTS cmd_test (id INTEGER PRIMARY KEY)');
                }

                public function down(\XoopsDatabase $db): void
                {
                    $db->exec('DROP TABLE IF EXISTS cmd_test');
                }

                public function version(): string
                {
                    return '1.0.0';
                }
            },
        ];

        return new MigrateCommand($this->runner, $resolver);
    }

    public function testMissingModuleReturnsError(): void
    {
        $cmd = $this->createCommand();
        $input = new Input([], []);
        $output = new Output();

        $exitCode = $cmd->execute($input, $output);

        $this->assertSame(1, $exitCode);
    }

    public function testSuccessfulMigration(): void
    {
        $cmd = $this->createCommand();
        $input = new Input([], ['module' => 'testmod']);
        $output = new Output();

        $exitCode = $cmd->execute($input, $output);

        $this->assertSame(0, $exitCode);
    }

    public function testForcePlanWithoutOperatorReturnsError(): void
    {
        $cmd = $this->createCommand();
        $input = new Input([], ['module' => 'testmod', 'force-plan' => '1']);
        $output = new Output();

        $exitCode = $cmd->execute($input, $output);

        $this->assertSame(1, $exitCode);
    }

    public function testForcePlanWithOperatorSucceeds(): void
    {
        $cmd = $this->createCommand();
        $input = new Input([], ['module' => 'testmod', 'force-plan' => '1', 'operator' => 'ci-bot']);
        $output = new Output();

        $exitCode = $cmd->execute($input, $output);

        $this->assertSame(0, $exitCode);
    }

    public function testNonInteractiveFlag(): void
    {
        $cmd = $this->createCommand();
        $input = new Input([], ['module' => 'testmod', 'non-interactive' => '1']);
        $output = new Output();

        $exitCode = $cmd->execute($input, $output);

        $this->assertSame(0, $exitCode);
    }

    public function testNoMigrationsAvailable(): void
    {
        $cmd = $this->createCommand(fn(string $module): array => []);
        $input = new Input([], ['module' => 'testmod']);
        $output = new Output();

        $exitCode = $cmd->execute($input, $output);

        $this->assertSame(0, $exitCode);
    }

    public function testGetNameAndDescription(): void
    {
        $cmd = $this->createCommand();

        $this->assertSame('migrate', $cmd->getName());
        $this->assertSame('Run pending database migrations', $cmd->getDescription());
    }
}
