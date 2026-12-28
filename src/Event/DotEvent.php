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

namespace Xmf\Event;

/**
 * String-based event for dot-notation event names (core.header.start, etc.).
 *
 * @tier     core
 * @source   XOOPS 2.6.0
 * @requires PHP 8.2+
 */
readonly class DotEvent implements EventInterface
{
    public function __construct(
        public string $name,
        public array $args = [],
    ) {
    }
}
