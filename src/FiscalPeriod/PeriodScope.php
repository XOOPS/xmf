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

namespace Xmf\FiscalPeriod;

use Xmf\Query\QueryBuilder;

/**
 * PeriodScope — QueryBuilder decorator that adds fiscal period date constraints.
 *
 * Usage:
 *   $scope = new PeriodScope($currentPeriod);
 *   $query = QueryBuilder::for('invoices')->select('*');
 *   $scope->apply($query, 'invoice_date');
 *
 * @tier     extended
 * @source   simantz kernel (period-aware queries)
 */
final class PeriodScope
{
    public function __construct(
        private readonly FiscalPeriod $period,
    ) {
    }

    /**
     * Add WHERE constraints to scope a single date column within the period.
     *
     * Adds: WHERE $dateColumn >= period.startDate AND $dateColumn <= period.endDate
     */
    public function apply(QueryBuilder $query, string $dateColumn = 'date_created'): QueryBuilder
    {
        return $query
            ->where($dateColumn, '>=', $this->period->startDate)
            ->where($dateColumn, '<=', $this->period->endDate);
    }

    /**
     * Add WHERE constraints for range columns that overlap with the period.
     *
     * Adds: WHERE $startCol <= period.endDate AND $endCol >= period.startDate
     * This implements the standard overlap check: A.start <= B.end AND A.end >= B.start
     */
    public function applyRange(QueryBuilder $query, string $startCol, string $endCol): QueryBuilder
    {
        return $query
            ->where($startCol, '<=', $this->period->endDate)
            ->where($endCol, '>=', $this->period->startDate);
    }

    public function getPeriod(): FiscalPeriod
    {
        return $this->period;
    }
}
