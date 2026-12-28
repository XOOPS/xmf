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

namespace Xmf\Taxonomy\Event;

/**
 * Dispatched when a term is assigned to an entity.
 *
 * TagModuleBridge listens for this event to sync with the legacy
 * XOOPS Tag module when the taxonomy name is 'tags'.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final readonly class TermAssigned
{
    public function __construct(
        public int $termId,
        public string $termName,
        public string $taxonomyName,
        public string $itemType,
        public int $itemId,
        public string $module,
    ) {
    }
}
