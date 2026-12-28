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

use Xmf\Enum\ComparisonOperator;

/**
 * CriteriaItem with bind-parameter safety and enum-based operators.
 *
 * @tier     core
 * @requires PHP 8.1+
 */
class TypedCriteriaItem extends \CriteriaElement
{
    public function __construct(
        private readonly string $column,
        private readonly mixed $value = null,
        private readonly ComparisonOperator $operator = ComparisonOperator::Equal,
        private readonly ?string $prefix = null,
        private readonly ?string $function = null,
    ) {
    }

    public function renderPrepared(): string
    {
        $col = $this->prefix !== null ? $this->prefix . '.' . $this->column : $this->column;

        if ($this->function !== null) {
            $col = $this->function . '(' . $col . ')';
        }

        $op = $this->operator;

        if ($op === ComparisonOperator::IsNull || $op === ComparisonOperator::IsNotNull) {
            return $col . ' ' . $op->value;
        }

        if ($op === ComparisonOperator::In || $op === ComparisonOperator::NotIn) {
            $values = (array) $this->value;
            $params = [];
            foreach ($values as $i => $v) {
                $params[] = ':' . UniqueBindParam::generate($this->column);
            }
            return $col . ' ' . $op->value . ' (' . implode(', ', $params) . ')';
        }

        if ($op === ComparisonOperator::Between) {
            $p1 = ':' . UniqueBindParam::generate($this->column);
            $p2 = ':' . UniqueBindParam::generate($this->column);
            return $col . ' BETWEEN ' . $p1 . ' AND ' . $p2;
        }

        $param = ':' . UniqueBindParam::generate($this->column);
        return $col . ' ' . $op->value . ' ' . $param;
    }

    /** @return array<string, mixed> */
    public function getBindParams(): array
    {
        $op = $this->operator;

        if ($op === ComparisonOperator::IsNull || $op === ComparisonOperator::IsNotNull) {
            return [];
        }

        if ($op === ComparisonOperator::In || $op === ComparisonOperator::NotIn) {
            $values = (array) $this->value;
            $params = [];
            foreach ($values as $v) {
                $params[UniqueBindParam::generate($this->column)] = $v;
            }
            return $params;
        }

        if ($op === ComparisonOperator::Between) {
            $vals = (array) $this->value;
            return [
                UniqueBindParam::generate($this->column) => $vals[0] ?? null,
                UniqueBindParam::generate($this->column) => $vals[1] ?? null,
            ];
        }

        return [UniqueBindParam::generate($this->column) => $this->value];
    }
}
