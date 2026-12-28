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
 * ObjectStatus — lifecycle states for any XoopsObject.
 *
 * @tier     core
 * @source   SmartObject (ipf_status field)
 * @requires PHP 8.1+
 */
enum ObjectStatus: int
{
    case Draft     = 0;
    case Published = 1;
    case Pending   = 2;
    case Rejected  = 3;
    case Archived  = 4;

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Pending => 'Pending',
            self::Rejected => 'Rejected',
            self::Archived => 'Archived',
        };
    }
    public function isVisible(): bool
    {
        return $this === self::Published;
    }
}
