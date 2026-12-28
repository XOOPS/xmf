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

namespace Xmf\Report;

use Xmf\Enum\ComparisonOperator;
use Xmf\Query\QueryBuilder;

/**
 * ReportDefinition — declarative report configuration that converts to QueryBuilder.
 *
 * @tier     infrastructure
 */
final class ReportDefinition implements \JsonSerializable
{
    /** @var list<ReportColumn> */
    private array $columns = [];

    /** @var list<string> */
    private array $groupByColumns = [];

    /** @var list<string> */
    private array $havingExpressions = [];

    /** @var list<array{column: string, operator: ComparisonOperator|string, value: mixed}> */
    private array $filters = [];

    /** @var list<array{column: string, direction: string}> */
    private array $orderByColumns = [];

    private ?int $limitValue = null;
    private int $offsetValue = 0;

    public function __construct(
        private readonly string $title,
        private readonly string $table,
    ) {
    }

    public function addColumn(ReportColumn $column): self
    {
        $this->columns[] = $column;
        return $this;
    }

    public function groupBy(string ...$columns): self
    {
        foreach ($columns as $column) {
            $this->groupByColumns[] = $column;
        }
        return $this;
    }

    public function having(string $expression): self
    {
        $this->havingExpressions[] = $expression;
        return $this;
    }

    public function filter(string $column, ComparisonOperator|string $op, mixed $value): self
    {
        $this->filters[] = ['column' => $column, 'operator' => $op, 'value' => $value];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->orderByColumns[] = ['column' => $column, 'direction' => $direction];
        return $this;
    }

    public function limit(int $limit, int $offset = 0): self
    {
        $this->limitValue = $limit;
        $this->offsetValue = $offset;
        return $this;
    }

    /**
     * Convert this definition to a QueryBuilder instance.
     */
    public function toQueryBuilder(): QueryBuilder
    {
        $expressions = array_map(
            static fn(ReportColumn $col): string => $col->toSqlExpression(),
            $this->columns,
        );

        $query = QueryBuilder::for($this->table)->unsafeNoLimit();

        if ($expressions !== []) {
            $query->select(...$expressions);
        }

        foreach ($this->filters as $filter) {
            $query->where($filter['column'], $filter['operator'], $filter['value']);
        }

        if ($this->groupByColumns !== []) {
            $query->groupBy(...$this->groupByColumns);
        }

        foreach ($this->havingExpressions as $having) {
            $query->having($having);
        }

        foreach ($this->orderByColumns as $order) {
            $query->orderBy($order['column'], $order['direction']);
        }

        if ($this->limitValue !== null) {
            $query->limit($this->limitValue, $this->offsetValue);
        }

        return $query;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @return list<ReportColumn>
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    public function getTable(): string
    {
        return $this->table;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'title' => $this->title,
            'table' => $this->table,
            'columns' => $this->columns,
            'groupBy' => $this->groupByColumns,
            'having' => $this->havingExpressions,
            'filters' => array_map(static fn(array $f): array => [
                'column' => $f['column'],
                'operator' => $f['operator'] instanceof ComparisonOperator ? $f['operator']->value : $f['operator'],
                'value' => $f['value'],
            ], $this->filters),
            'orderBy' => $this->orderByColumns,
            'limit' => $this->limitValue,
            'offset' => $this->offsetValue,
        ];
    }
}
