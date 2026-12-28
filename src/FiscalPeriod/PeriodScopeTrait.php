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
 * PeriodScopeTrait — convenience trait for handlers/repositories to apply period scoping.
 *
 * @tier     extended
 * @source   simantz kernel
 */
trait PeriodScopeTrait
{
    /**
     * Scope a query to a specific fiscal period.
     */
    public function scopeToPeriod(
        QueryBuilder $query,
        FiscalPeriod $period,
        string $dateColumn = 'date_created',
    ): QueryBuilder {
        $scope = new PeriodScope($period);
        return $scope->apply($query, $dateColumn);
    }

    /**
     * Scope a query to the current open fiscal period from a provider.
     *
     * Returns the query unmodified if no current period exists.
     */
    public function scopeToCurrentPeriod(
        QueryBuilder $query,
        PeriodProviderInterface $provider,
        string $dateColumn = 'date_created',
    ): QueryBuilder {
        $period = $provider->current();

        if ($period === null) {
            return $query;
        }

        return $this->scopeToPeriod($query, $period, $dateColumn);
    }
}
