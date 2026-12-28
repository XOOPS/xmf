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

namespace Xmf\Module\Discovery\Event;

use Xmf\Module\Bootstrap\ModuleBootstrapInterface;

/**
 * Dispatched after module discovery completes.
 *
 * @tier 1 (core)
 */
final readonly class ModulesDiscovered
{
    /**
     * @param array<string, ModuleBootstrapInterface> $modules dirname => bootstrap instance
     */
    public function __construct(
        /** Discovered modules */
        public array $modules,
        /** Number of modules discovered */
        public int $count,
    ) {
    }
}
