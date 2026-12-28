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
 * AggregateFunction — SQL aggregate functions for report columns.
 *
 * @tier     core
 * @requires PHP 8.1+
 */
enum AggregateFunction: string
{
    case Count = 'COUNT';
    case Sum   = 'SUM';
    case Avg   = 'AVG';
    case Min   = 'MIN';
    case Max   = 'MAX';

    /**
     * Wrap a column name with this aggregate function.
     *
     * Example: AggregateFunction::Sum->wrap('amount') returns "SUM(amount)"
     */
    public function wrap(string $column): string
    {
        return $this->value . '(' . $column . ')';
    }
}
