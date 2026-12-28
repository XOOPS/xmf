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
 * RowStatus — audit-trail status flags from XBS CDM pattern.
 *
 * @tier     core
 * @requires PHP 8.1+
 */
enum RowStatus: string
{
    case Active  = 'Active';
    case Defunct = 'Defunct';
    case Suspend = 'Suspend';

    public function isUsable(): bool
    {
        return $this === self::Active;
    }
}
