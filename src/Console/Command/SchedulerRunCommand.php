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
use Xmf\Scheduler\TaskRunner;

/**
 * CLI command to run due scheduled tasks.
 *
 * Usage: bin/console scheduler:run [--force]
 *
 * @tier 3 (infrastructure)
 */
final class SchedulerRunCommand implements CommandInterface
{
    public function __construct(
        private readonly TaskRunner $runner,
    ) {
    }

    public function getName(): string
    {
        return 'scheduler:run';
    }

    public function getDescription(): string
    {
        return 'Run all due scheduled tasks';
    }

    public function execute(Input $input, Output $output): int
    {
        $now = new \DateTimeImmutable();
        $output->writeln('Scheduler run at ' . $now->format('Y-m-d H:i:s'));

        $results = $this->runner->runDueTasks($now);

        if (empty($results)) {
            $output->writeln('No tasks due.');
            return 0;
        }

        $rows = [];
        $hasFailure = false;
        foreach ($results as $result) {
            $rows[] = [
                $result->taskName,
                $result->success ? 'OK' : 'FAIL',
                $result->message,
            ];
            if (!$result->success) {
                $hasFailure = true;
            }
        }

        $output->table(['Task', 'Status', 'Message'], $rows);
        $output->writeln(count($results) . ' task(s) executed.');

        return $hasFailure ? 1 : 0;
    }
}
