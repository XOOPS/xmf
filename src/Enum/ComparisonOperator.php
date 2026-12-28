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
 * ComparisonOperator — type-safe SQL comparison operators.
 *
 * @tier     core
 * @requires PHP 8.1+
 */
enum ComparisonOperator: string
{
    case Equal          = '=';
    case NotEqual       = '!=';
    case GreaterThan    = '>';
    case GreaterOrEqual = '>=';
    case LessThan       = '<';
    case LessOrEqual    = '<=';
    case Like           = 'LIKE';
    case NotLike        = 'NOT LIKE';
    case In             = 'IN';
    case NotIn          = 'NOT IN';
    case Between        = 'BETWEEN';
    case IsNull         = 'IS NULL';
    case IsNotNull      = 'IS NOT NULL';

    public static function resolve(self|string $op): self
    {
        if ($op instanceof self) {
            return $op;
        }

        return self::from($op);
    }
}
