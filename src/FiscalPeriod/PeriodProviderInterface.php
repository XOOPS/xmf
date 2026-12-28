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

/**
 * Contract for resolving fiscal periods.
 *
 * Modules implement this to provide their own period resolution strategy
 * (e.g., from database, configuration, or external service).
 *
 * @tier     extended
 * @source   simantz kernel
 */
interface PeriodProviderInterface
{
    /**
     * Get the current open fiscal period (if any).
     */
    public function current(): ?FiscalPeriod;

    /**
     * Find a fiscal period by its ID.
     */
    public function findById(int $id): ?FiscalPeriod;

    /**
     * Find the fiscal period that contains the given timestamp.
     */
    public function findForDate(int $timestamp): ?FiscalPeriod;
}
