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

namespace Xmf\Attribute;

/**
 * Column attribute — maps a plain entity property to a database column.
 *
 * Used by EntityMetadata to build column↔property maps via reflection.
 * Convention: if name is empty, the column name is derived from the
 * property name using camelCase → snake_case conversion.
 *
 * @tier     core
 * @requires PHP 8.4+
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class Column
{
    public function __construct(public string $name = '', public bool $primaryKey = false, public bool $autoIncrement = false,)
    {
    }
}
