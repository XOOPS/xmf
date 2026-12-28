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

use Xmf\Enum\{ComparisonOperator, QueryCondition};

/**
 * Fluent query builder replacing CriteriaCompo for complex queries.
 *
 * @tier     extended
 * @requires PHP 8.4+
 */
final class QueryBuilder
{
    private string $table;
    private array $columns = ['*'];
    private array $wheres = [];
    private array $binds = [];
    private ?int $limit = null;
    private ?int $offset = null;
    private array $orderBy = [];
    private array $joins = [];
    private array $eagerLoad = [];
    private ?int $safetyLimit = 10000;
    private static array $macros = [];

    private array $groupBy = [];
    private array $having = [];

    private function __construct(string $table)
    {
        $this->assertSafeSqlFragment($table, 'table');
        $this->table = $table;
    }

    public static function for(string $table): self
    {
        return new self($table);
    }

    public function select(string ...$columns): self
    {
        foreach ($columns as $column) {
            $this->assertSafeSqlFragment($column, 'select column');
        }
        $this->columns = $columns;
        return $this;
    }

    public function where(string $column, ComparisonOperator|string $op, mixed $value = null): self
    {
        return $this->addWhere($column, $op, $value, 'AND');
    }

    /**
     * Add an OR WHERE condition.
     *
     * Same as where(), but joins with OR instead of AND.
     */
    public function orWhere(string $column, ComparisonOperator|string $op, mixed $value = null): self
    {
        return $this->addWhere($column, $op, $value, 'OR');
    }

    private function addWhere(string $column, ComparisonOperator|string $op, mixed $value, string $condition): self
    {
        $this->assertSafeSqlFragment($column, 'where column');
        $operator = $op instanceof ComparisonOperator ? $op : ComparisonOperator::resolve($op);
        $param = UniqueBindParam::generate($column);
        $this->wheres[] = ['type' => 'basic', 'column' => $column, 'operator' => $operator, 'param' => $param, 'condition' => $condition];

        if ($operator !== ComparisonOperator::IsNull && $operator !== ComparisonOperator::IsNotNull) {
            $this->binds[$param] = $value;
        }

        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        $this->assertSafeSqlFragment($column, 'whereIn column');
        $params = [];
        foreach ($values as $v) {
            $param = UniqueBindParam::generate($column);
            $params[] = $param;
            $this->binds[$param] = $v;
        }
        $this->wheres[] = ['type' => 'in', 'column' => $column, 'params' => $params, 'condition' => 'AND'];
        return $this;
    }

    public function whereNested(\Closure $callback, QueryCondition $cond = QueryCondition::And): self
    {
        $nested = new self($this->table);
        $callback($nested);
        $this->wheres[] = ['type' => 'nested', 'builder' => $nested, 'condition' => $cond->value];
        $this->binds = array_merge($this->binds, $nested->binds);
        return $this;
    }

    /**
     * Group related WHERE conditions with parentheses.
     *
     * Readable alias for whereNested(). Defaults to AND conjunction,
     * matching SQL's natural precedence.
     *
     * @param \Closure(self): void $callback Receives a fresh QueryBuilder for the group
     * @param QueryCondition $cond How this group joins the parent (AND or OR)
     */
    public function whereGroup(\Closure $callback, QueryCondition $cond = QueryCondition::And): self
    {
        return $this->whereNested($callback, $cond);
    }

    public function join(string $table, string $on, string $type = 'INNER'): self
    {
        $this->assertSafeSqlFragment($table, 'join table');
        $this->assertSafeSqlFragment($on, 'join condition');
        $this->joins[] = ['table' => $table, 'on' => $on, 'type' => strtoupper($type)];
        return $this;
    }

    public function orderBy(string $column, string $dir = 'ASC'): self
    {
        $this->assertSafeSqlFragment($column, 'orderBy column');
        $direction = strtoupper($dir);
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new \InvalidArgumentException("Invalid sort direction '{$dir}'.");
        }
        $this->orderBy[] = ['column' => $column, 'direction' => $direction];
        return $this;
    }

    public function limit(int $limit, int $offset = 0): self
    {
        $this->limit = $limit;
        $this->offset = $offset > 0 ? $offset : null;
        return $this;
    }

    public function with(string $relation, ?\Closure $constraints = null): self
    {
        $this->eagerLoad[$relation] = $constraints;
        return $this;
    }

    public function unsafeNoLimit(): self
    {
        $this->safetyLimit = null;
        return $this;
    }

    public static function macro(string $name, \Closure $fn): void
    {
        self::$macros[$name] = $fn;
    }

    public function groupBy(string ...$columns): self
    {
        foreach ($columns as $column) {
            $this->assertSafeSqlFragment($column, 'groupBy column');
            $this->groupBy[] = $column;
        }
        return $this;
    }

    public function having(string $expression): self
    {
        $this->assertSafeSqlFragment($expression, 'having expression');
        $this->having[] = $expression;
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = $offset > 0 ? $offset : null;
        return $this;
    }

    public function subQuery(string $table, \Closure $callback): self
    {
        $sub = new self($table);
        $callback($sub);
        $this->wheres[] = ['type' => 'raw', 'sql' => 'EXISTS (' . $sub->toSql() . ')', 'condition' => 'AND'];
        $this->binds = array_merge($this->binds, $sub->binds);
        return $this;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function execute(?\XoopsDatabase $db = null): array
    {
        $database = $db ?? \XoopsDatabaseFactory::getDatabaseConnection();
        $sql = $this->toSql();

        foreach ($this->binds as $param => $value) {
            if ($value === null) {
                $replace = 'NULL';
            } elseif (is_int($value) || is_float($value)) {
                $replace = (string) $value;
            } elseif (is_bool($value)) {
                $replace = $value ? '1' : '0';
            } elseif (is_string($value)) {
                $replace = $database->quote($value);
            } else {
                /** @var scalar $value */
                $replace = $database->quote((string) $value);
            }
            $pattern = '/:' . preg_quote($param, '/') . '(?![A-Za-z0-9_])/';
            $updatedSql = preg_replace($pattern, addcslashes($replace, '\\$'), $sql);
            if ($updatedSql === null) {
                throw new \RuntimeException("Failed to bind query parameter :{$param}.");
            }
            $sql = $updatedSql;
        }

        $result = $database->query($sql);
        if ($result === false) {
            return [];
        }

        /** @var \mysqli_result $result */
        $rows = [];
        while (is_array($row = $database->fetchArray($result))) {
            $rows[] = $row;
        }
        $database->freeRecordSet($result);
        return $rows;
    }

    public static function fromCriteria(string $table, \CriteriaElement $criteria): self
    {
        $builder = new self($table);
        $where = $criteria->render();
        if ($where !== '') {
            // Store original CriteriaElement alongside rendered SQL for toCriteria()
            // round-trip support. toSql() uses 'sql', toCriteria() uses 'criteria'.
            $builder->wheres[] = [
                'type' => 'criteria_bridge',
                'sql' => $where,
                'criteria' => $criteria,
                'condition' => 'AND',
            ];
        }

        $sort = $criteria->getSort();
        if ($sort !== '') {
            $builder->orderBy($sort, $criteria->getOrder());
        }

        $limit = $criteria->getLimit();
        if ($limit > 0) {
            $builder->limit($limit, $criteria->getStart());
        }

        return $builder;
    }

    /**
     * Convert this query to a CriteriaCompo for use with legacy handlers.
     *
     * This is a migration bridge. Use it when your module still relies on
     * XoopsPersistableObjectHandler for data hydration. When you adopt
     * EntityRepository, replace toCriteria() calls with execute().
     *
     * @throws \LogicException If the query uses features CriteriaCompo
     *                         cannot represent (joins, groupBy, having,
     *                         subqueries, raw where clauses).
     */
    public function toCriteria(): \CriteriaCompo
    {
        $this->assertConvertible();

        $compo = new \CriteriaCompo();

        /** @var array<string, mixed> $where */
        foreach ($this->wheres as $where) {
            $this->addWhereToCriteria($compo, $where);
        }

        $this->applySortToCriteria($compo);
        $this->applyLimitToCriteria($compo);

        return $compo;
    }

    /**
     * @throws \LogicException
     */
    private function assertConvertible(): void
    {
        if ($this->joins !== []) {
            throw new \LogicException(
                'This query uses joins which CriteriaCompo cannot represent. '
                . 'Use execute() for direct SQL execution, or adopt EntityRepository.'
            );
        }
        if ($this->groupBy !== []) {
            throw new \LogicException(
                'This query uses GROUP BY which CriteriaCompo cannot represent. '
                . 'Use execute() for direct SQL execution, or adopt EntityRepository.'
            );
        }
        if ($this->having !== []) {
            throw new \LogicException(
                'This query uses HAVING which CriteriaCompo cannot represent. '
                . 'Use execute() for direct SQL execution, or adopt EntityRepository.'
            );
        }
    }

    /** @param array<string, mixed> $where */
    private function addWhereToCriteria(\CriteriaCompo $compo, array $where): void
    {
        /** @var string $condition */
        $condition = $where['condition'] ?? 'AND';
        /** @var string $type */
        $type = $where['type'];

        if ($type === 'criteria_bridge') {
            /** @var \CriteriaElement $bridgedCriteria */
            $bridgedCriteria = $where['criteria'];
            $compo->add($bridgedCriteria, $condition);
            return;
        }

        match ($type) {
            'basic' => $this->addBasicWhereToCriteria($compo, $where, $condition),
            'in' => $this->addInWhereToCriteria($compo, $where, $condition),
            'nested' => $this->addNestedWhereToCriteria($compo, $where, $condition),
            'raw' => throw new \LogicException(
                'This query contains raw SQL clauses which CriteriaCompo cannot represent. '
                . 'Use execute() for direct SQL execution, or adopt EntityRepository.'
            ),
            default => throw new \LogicException("Unknown where type: {$type}"),
        };
    }

    /** @param array<string, mixed> $where */
    private function addBasicWhereToCriteria(\CriteriaCompo $compo, array $where, string $condition): void
    {
        /** @var ComparisonOperator $operator */
        $operator = $where['operator'];
        /** @var string $column */
        $column = $where['column'];

        if ($operator === ComparisonOperator::IsNull || $operator === ComparisonOperator::IsNotNull) {
            $compo->add(new \Criteria($column, '', $operator->value), $condition);
            return;
        }

        /** @var string $param */
        $param = $where['param'];
        /** @var scalar $rawValue */
        $rawValue = $this->binds[$param] ?? '';
        $compo->add(new \Criteria($column, (string) $rawValue, $operator->value), $condition);
    }

    /** @param array<string, mixed> $where */
    private function addInWhereToCriteria(\CriteriaCompo $compo, array $where, string $condition): void
    {
        $values = [];
        /** @var list<string> $params */
        $params = $where['params'];
        foreach ($params as $param) {
            $values[] = $this->binds[$param] ?? '';
        }
        /** @var string $column */
        $column = $where['column'];
        $compo->add(new \Criteria($column, $values, 'IN'), $condition);
    }

    /** @param array<string, mixed> $where */
    private function addNestedWhereToCriteria(\CriteriaCompo $compo, array $where, string $condition): void
    {
        /** @var self $nested */
        $nested = $where['builder'];
        $subCompo = new \CriteriaCompo();
        /** @var array<string, mixed> $subWhere */
        foreach ($nested->wheres as $subWhere) {
            $nested->addWhereToCriteria($subCompo, $subWhere);
        }
        $compo->add($subCompo, $condition);
    }

    private function applySortToCriteria(\CriteriaCompo $compo): void
    {
        if ($this->orderBy === []) {
            return;
        }
        $columns = array_column($this->orderBy, 'column');
        $directions = array_column($this->orderBy, 'direction');
        $compo->setSort(implode(',', $columns));
        $compo->setOrder(implode(',', $directions));
    }

    private function applyLimitToCriteria(\CriteriaCompo $compo): void
    {
        $effectiveLimit = $this->limit ?? $this->safetyLimit;
        if ($effectiveLimit !== null) {
            $compo->setLimit($effectiveLimit);
        }
        if ($this->offset !== null && $this->offset > 0) {
            $compo->setStart($this->offset);
        }
    }

    public function toSql(): string
    {
        $sql = 'SELECT ' . implode(', ', $this->columns);
        $sql .= ' FROM ' . $this->table;

        foreach ($this->joins as $join) {
            $sql .= ' ' . $join['type'] . ' JOIN ' . $join['table'] . ' ON ' . $join['on'];
        }

        $whereClauses = $this->buildWhereClauses();
        if ($whereClauses !== '') {
            $sql .= ' WHERE ' . $whereClauses;
        }

        if ($this->groupBy !== []) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groupBy);
        }

        if ($this->having !== []) {
            $sql .= ' HAVING ' . implode(' AND ', $this->having);
        }

        if ($this->orderBy !== []) {
            $parts = [];
            foreach ($this->orderBy as $order) {
                $parts[] = $order['column'] . ' ' . $order['direction'];
            }
            $sql .= ' ORDER BY ' . implode(', ', $parts);
        }

        $effectiveLimit = $this->limit ?? $this->safetyLimit;
        if ($effectiveLimit !== null) {
            $sql .= ' LIMIT ' . $effectiveLimit;
        }

        if ($this->offset !== null && $this->offset > 0) {
            $sql .= ' OFFSET ' . $this->offset;
        }

        return $sql;
    }

    /** @return array<string, mixed> */
    public function getBindings(): array
    {
        return $this->binds;
    }

    /** @return array<string, ?\Closure> */
    public function getEagerLoads(): array
    {
        return $this->eagerLoad;
    }

    public function getLimit(): ?int
    {
        return $this->limit ?? $this->safetyLimit;
    }

    public function getOffset(): ?int
    {
        return $this->offset;
    }

    /**
     * @return array{column: string, direction: string}|null
     */
    public function getPrimaryOrder(): ?array
    {
        if ($this->orderBy === []) {
            return null;
        }

        /** @var array{column: string, direction: string} */
        return $this->orderBy[0];
    }

    public function chunk(int $size, callable $callback): void
    {
        $offset = 0;
        while (true) {
            $this->limit = $size;
            $this->offset = $offset;
            $sql = $this->toSql();
            $shouldContinue = $callback($sql, $this->binds, $offset);
            if ($shouldContinue === false) {
                break;
            }
            $offset += $size;
        }
    }

    /** @param string $name */
    public function __call(string $name, array $arguments): mixed
    {
        if (isset(self::$macros[$name])) {
            return (self::$macros[$name])($this, ...$arguments);
        }

        throw new \BadMethodCallException("Method {$name} does not exist.");
    }

    private function buildWhereClauses(): string
    {
        $clauses = [];
        foreach ($this->wheres as $i => $where) {
            $clause = match ($where['type']) {
                'basic' => $this->buildBasicWhere($where),
                'in' => $where['column'] . ' IN (:' . implode(', :', $where['params']) . ')',
                'nested' => '(' . $where['builder']->buildWhereClauses() . ')',
                'raw', 'criteria_bridge' => $where['sql'],
                default => '',
            };

            if ($clause === '') {
                continue;
            }

            if ($i === 0) {
                $clauses[] = $clause;
            } else {
                $clauses[] = $where['condition'] . ' ' . $clause;
            }
        }

        return implode(' ', $clauses);
    }

    private function buildBasicWhere(array $where): string
    {
        $op = $where['operator'];

        if ($op === ComparisonOperator::IsNull || $op === ComparisonOperator::IsNotNull) {
            return $where['column'] . ' ' . $op->value;
        }

        return $where['column'] . ' ' . $op->value . ' :' . $where['param'];
    }

    private function assertSafeSqlFragment(string $fragment, string $context): void
    {
        if ($fragment === '') {
            throw new \InvalidArgumentException("Empty {$context} is not allowed.");
        }

        if (preg_match('/(;|--|\/\*|\*\/)/', $fragment) === 1) {
            throw new \InvalidArgumentException("Unsafe {$context} fragment '{$fragment}'.");
        }
    }
}
