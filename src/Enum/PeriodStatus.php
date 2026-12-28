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

namespace Xmf\Enum;

/**
 * PeriodStatus — lifecycle states for fiscal periods.
 *
 * @tier     core
 * @source   simantz kernel (FiscalPeriod)
 * @requires PHP 8.1+
 */
enum PeriodStatus: int
{
    case Open     = 1;
    case Closed   = 2;
    case Locked   = 3;
    case Archived = 4;

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Closed => 'Closed',
            self::Locked => 'Locked',
            self::Archived => 'Archived',
        };
    }

    /**
     * Whether transactions can be posted to this period.
     */
    public function isWritable(): bool
    {
        return $this === self::Open;
    }

    /**
     * Whether this period can be reopened (only Closed periods).
     */
    public function canReopen(): bool
    {
        return $this === self::Closed;
    }
}
