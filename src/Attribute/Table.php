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
 * Table attribute — maps an entity class to a database table.
 *
 * Used by EntityMetadata to resolve the table name for persistence.
 * Convention: if name is empty, the table name is derived from the
 * short class name using camelCase → snake_case conversion.
 *
 * @tier     core
 * @requires PHP 8.4+
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Table
{
    public function __construct(public string $name = '',)
    {
    }
}
