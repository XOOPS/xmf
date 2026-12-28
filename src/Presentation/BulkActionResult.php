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

namespace Xmf\Presentation;

/**
 * Outcome of a bulk-action execution: which action ran (if any), over which
 * ids, and how many rows it affected. A `none()` result means the request
 * carried no whitelisted action or no valid selection — nothing was run.
 */
final readonly class BulkActionResult
{
    /** @param list<int> $ids */
    public function __construct(
        public ?string $action,
        public int $count,
        public array $ids,
    ) {
    }

    public static function none(): self
    {
        return new self(null, 0, []);
    }

    /** True when a whitelisted action ran over a non-empty selection. */
    public function ran(): bool
    {
        return $this->action !== null;
    }
}
