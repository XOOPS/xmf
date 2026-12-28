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

use Xmf\Cache\CacheBackendInterface;
use Xmf\Console\CommandInterface;
use Xmf\Console\Input;
use Xmf\Console\Output;

/**
 * CLI command to clear cache.
 *
 * Usage: bin/console cache:clear
 *
 * @tier 3 (infrastructure)
 */
final class CacheClearCommand implements CommandInterface
{
    public function __construct(
        private readonly CacheBackendInterface $cache,
    ) {
    }

    public function getName(): string
    {
        return 'cache:clear';
    }

    public function getDescription(): string
    {
        return 'Clear application cache';
    }

    public function execute(Input $input, Output $output): int
    {
        $output->writeln('Clearing cache...');

        if ($this->cache->clear()) {
            $output->success('Cache cleared.');
            return 0;
        }

        $output->error('Failed to clear cache.');
        return 1;
    }
}
