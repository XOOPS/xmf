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
use Xmf\Queue\QueueRunner;

/**
 * CLI command to process queued jobs.
 *
 * Usage: bin/console queue:work [--limit=10] [--queue=default]
 *
 * @tier 3 (infrastructure)
 */
final class QueueWorkCommand implements CommandInterface
{
    public function __construct(
        private readonly QueueRunner $queueRunner,
    ) {
    }

    public function getName(): string
    {
        return 'queue:work';
    }

    public function getDescription(): string
    {
        return 'Process queued jobs';
    }

    public function execute(Input $input, Output $output): int
    {
        $limit = (int) ($input->getOption('limit', '10'));
        $queue = $input->getOption('queue', 'default') ?? 'default';

        $output->writeln("Processing up to {$limit} job(s) from '{$queue}' queue...");

        $processed = $this->queueRunner->run($limit, $queue);

        $output->writeln("{$processed} job(s) processed.");

        return 0;
    }
}
