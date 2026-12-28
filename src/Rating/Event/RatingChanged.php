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

namespace Xmf\Rating\Event;

/**
 * Dispatched when an existing rating vote is changed to a different value.
 *
 * @tier infrastructure
 */
final readonly class RatingChanged
{
    public function __construct(
        public string $module,
        public string $entityType,
        public int $entityId,
        public int $uid,
        public string $oldValue,
        public string $newValue,
    ) {
    }
}
