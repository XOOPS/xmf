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

namespace Xmf\Console;

/**
 * Contract for CLI commands.
 *
 * Implement this interface and register with Application to create
 * a command available via the CLI runner.
 *
 * @tier 1 (core — zero XOOPS deps)
 */
interface CommandInterface
{
    /**
     * Command name (used in argv routing, e.g. "scheduler:run").
     */
    public function getName(): string;

    /**
     * Short description for help listing.
     */
    public function getDescription(): string;

    /**
     * Execute the command.
     *
     * @return int Exit code (0 = success)
     */
    public function execute(Input $input, Output $output): int;
}
