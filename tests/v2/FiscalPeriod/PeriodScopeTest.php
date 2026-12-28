<?php

declare(strict_types=1);

namespace Xmf\Test\FiscalPeriod;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\PeriodStatus;
use Xmf\FiscalPeriod\FiscalPeriod;
use Xmf\FiscalPeriod\PeriodScope;
use Xmf\Query\QueryBuilder;

final class PeriodScopeTest extends TestCase
{
    private FiscalPeriod $period;

    protected function setUp(): void
    {
        $this->period = new FiscalPeriod(
            id: 1,
            name: 'FY2026-Q1',
            startDate: 1000,
            endDate: 2000,
            status: PeriodStatus::Open,
        );
    }

    public function testApplyAddsWhereConstraints(): void
    {
        $scope = new PeriodScope($this->period);
        $query = QueryBuilder::for('invoices')->select('*');

        $result = $scope->apply($query, 'invoice_date');

        $sql = $result->toSql();
        self::assertStringContainsString('invoice_date >= ', $sql);
        self::assertStringContainsString('invoice_date <= ', $sql);

        $binds = $result->getBindings();
        self::assertContains(1000, $binds);
        self::assertContains(2000, $binds);
    }

    public function testApplyDefaultColumn(): void
    {
        $scope = new PeriodScope($this->period);
        $query = QueryBuilder::for('entries')->select('*');

        $result = $scope->apply($query);

        $sql = $result->toSql();
        self::assertStringContainsString('date_created', $sql);
    }

    public function testApplyRangeAddsOverlapConstraints(): void
    {
        $scope = new PeriodScope($this->period);
        $query = QueryBuilder::for('contracts')->select('*');

        $result = $scope->applyRange($query, 'start_date', 'end_date');

        $sql = $result->toSql();
        self::assertStringContainsString('start_date <= ', $sql);
        self::assertStringContainsString('end_date >= ', $sql);

        $binds = $result->getBindings();
        // start_date <= period.endDate (2000)
        self::assertContains(2000, $binds);
        // end_date >= period.startDate (1000)
        self::assertContains(1000, $binds);
    }

    public function testGetPeriod(): void
    {
        $scope = new PeriodScope($this->period);
        self::assertSame($this->period, $scope->getPeriod());
    }

    public function testApplyChains(): void
    {
        $scope = new PeriodScope($this->period);
        $query = QueryBuilder::for('journal_entries')
            ->select('id', 'amount')
            ->where('org_id', '=', 5);

        $result = $scope->apply($query, 'posted_date');

        $sql = $result->toSql();
        // Should have 3 WHERE conditions: org_id, posted_date >=, posted_date <=
        self::assertStringContainsString('org_id', $sql);
        self::assertStringContainsString('posted_date', $sql);
    }

    public function testApplyRangeWithSameColumn(): void
    {
        $scope = new PeriodScope($this->period);
        $query = QueryBuilder::for('events')->select('*');

        $result = $scope->applyRange($query, 'event_date', 'event_date');

        $sql = $result->toSql();
        // Both constraints on same column
        self::assertStringContainsString('event_date', $sql);
    }
}
