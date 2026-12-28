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

namespace Xmf\Console\Command;

use Xmf\Console\CommandInterface;
use Xmf\Console\Input;
use Xmf\Console\Output;
use Xmf\Database\MigrationRunner;

/**
 * CLI command to run database migrations.
 *
 * Requires a migration resolver callable that returns Migration[] for a module.
 *
 * Usage: bin/console migrate --module=xmfblog
 *        bin/console migrate --module=xmfblog --operator=ci --force-plan
 *        bin/console migrate --module=xmfblog --non-interactive
 *
 * Constitution VIII: CLI is the authoritative execution path for structural changes.
 *
 * @tier 3 (infrastructure)
 */
final class MigrateCommand implements CommandInterface
{
    /** @var \Closure(string): list<\Xmf\Database\Migration|\Xmf\Database\DataMigration> */
    private \Closure $migrationResolver;

    /**
     * @param callable(string): list<\Xmf\Database\Migration|\Xmf\Database\DataMigration> $migrationResolver
     */
    public function __construct(
        private readonly MigrationRunner $migrationRunner,
        callable $migrationResolver,
    ) {
        $this->migrationResolver = $migrationResolver(...);
    }

    public function getName(): string
    {
        return 'migrate';
    }

    public function getDescription(): string
    {
        return 'Run pending database migrations';
    }

    public function execute(Input $input, Output $output): int
    {
        $module = $input->getOption('module');
        $operator = $input->getOption('operator', '');
        $forcePlan = $input->getOption('force-plan') !== null;
        $nonInteractive = $input->getOption('non-interactive') !== null;

        if ($module === null) {
            $output->error('The --module option is required.');
            return 1;
        }

        // --force-plan requires --operator
        if ($forcePlan && ($operator === null || $operator === '')) {
            $output->error('The --force-plan flag requires --operator=<name> to identify who authorized the plan change.');
            return 1;
        }

        $output->writeln("Running migrations for module '{$module}'...");

        try {
            $migrations = ($this->migrationResolver)($module);

            if ($migrations === []) {
                $output->writeln('No pending migrations.');
                return 0;
            }

            $applied = $this->migrationRunner->migrate(
                $module,
                $migrations,
                operator: $operator ?? '',
                executionContext: 'cli',
            );

            if ($applied === []) {
                $output->writeln('No pending migrations.');
            } else {
                $output->success(count($applied) . ' migration(s) applied: ' . implode(', ', $applied));
            }

            return 0;
        } catch (\Throwable $e) {
            $output->error('Migration failed: ' . $e->getMessage());
            return 1;
        }
    }
}
