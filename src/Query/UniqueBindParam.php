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

namespace Xmf\Query;

/**
 * Generates unique :named bind parameter keys for PDO safety.
 *
 * @tier     core
 * @requires PHP 8.1+
 */
final class UniqueBindParam
{
    private static int $counter = 0;
    private function __construct()
    {
    }
    public static function generate(string $column): string
    {
        return 'p_' . $column . '_' . (++self::$counter);
    }
}
