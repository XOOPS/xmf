<?php

declare(strict_types=1);

namespace Xmf\Test\FiscalPeriod;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\PeriodStatus;
use Xmf\FiscalPeriod\FiscalPeriod;
use Xmf\FiscalPeriod\PeriodProviderInterface;
use Xmf\FiscalPeriod\PeriodScopeTrait;
use Xmf\Query\QueryBuilder;

final class PeriodScopeTraitTest extends TestCase
{
    private object $handler;

    protected function setUp(): void
    {
        $this->handler = new class {
            use PeriodScopeTrait;
        };
    }

    public function testScopeToPeriod(): void
    {
        $period = new FiscalPeriod(
            id: 1,
            name: 'Q1',
            startDate: 1000,
            endDate: 2000,
            status: PeriodStatus::Open,
        );

        $query = QueryBuilder::for('invoices')->select('*');
        $result = $this->handler->scopeToPeriod($query, $period, 'invoice_date');

        $sql = $result->toSql();
        self::assertStringContainsString('invoice_date >= ', $sql);
        self::assertStringContainsString('invoice_date <= ', $sql);
    }

    public function testScopeToCurrentPeriodWithProvider(): void
    {
        $period = new FiscalPeriod(
            id: 1,
            name: 'Current',
            startDate: 1000,
            endDate: 2000,
            status: PeriodStatus::Open,
        );

        $provider = $this->createMock(PeriodProviderInterface::class);
        $provider->method('current')->willReturn($period);

        $query = QueryBuilder::for('entries')->select('*');
        $result = $this->handler->scopeToCurrentPeriod($query, $provider);

        $sql = $result->toSql();
        self::assertStringContainsString('date_created >= ', $sql);
        self::assertStringContainsString('date_created <= ', $sql);
    }

    public function testScopeToCurrentPeriodWithNullProvider(): void
    {
        $provider = $this->createMock(PeriodProviderInterface::class);
        $provider->method('current')->willReturn(null);

        $query = QueryBuilder::for('entries')->select('*');
        $result = $this->handler->scopeToCurrentPeriod($query, $provider);

        // Query should be unmodified (no WHERE added)
        $sql = $result->toSql();
        self::assertStringNotContainsString('WHERE', $sql);
    }

    public function testScopeToPeriodDefaultColumn(): void
    {
        $period = new FiscalPeriod(
            id: 1,
            name: 'Q1',
            startDate: 500,
            endDate: 1500,
            status: PeriodStatus::Open,
        );

        $query = QueryBuilder::for('journal')->select('*');
        $result = $this->handler->scopeToPeriod($query, $period);

        $sql = $result->toSql();
        self::assertStringContainsString('date_created', $sql);
    }
}
