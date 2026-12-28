<?php

declare(strict_types=1);

namespace Xmf\Test\FiscalPeriod;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\PeriodStatus;
use Xmf\FiscalPeriod\FiscalPeriod;

final class FiscalPeriodTest extends TestCase
{
    private function makePeriod(
        int $id = 1,
        string $name = 'FY2026-Q1',
        ?int $startDate = null,
        ?int $endDate = null,
        PeriodStatus $status = PeriodStatus::Open,
        int $organizationId = 0,
    ): FiscalPeriod {
        return new FiscalPeriod(
            id: $id,
            name: $name,
            startDate: $startDate ?? strtotime('2026-01-01'),
            endDate: $endDate ?? strtotime('2026-03-31'),
            status: $status,
            organizationId: $organizationId,
        );
    }

    public function testConstruction(): void
    {
        $period = $this->makePeriod();

        self::assertSame(1, $period->id);
        self::assertSame('FY2026-Q1', $period->name);
        self::assertSame(PeriodStatus::Open, $period->status);
        self::assertSame(0, $period->organizationId);
    }

    public function testEndDateBeforeStartDateThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('End date');

        new FiscalPeriod(
            id: 1,
            name: 'Bad',
            startDate: 2000,
            endDate: 1000,
            status: PeriodStatus::Open,
        );
    }

    public function testContainsTimestamp(): void
    {
        $start = strtotime('2026-01-01');
        $end = strtotime('2026-03-31');
        $period = $this->makePeriod(startDate: $start, endDate: $end);

        // Within range
        self::assertTrue($period->contains(strtotime('2026-02-15')));
        // Boundary: start
        self::assertTrue($period->contains($start));
        // Boundary: end
        self::assertTrue($period->contains($end));
        // Outside: before
        self::assertFalse($period->contains(strtotime('2025-12-31')));
        // Outside: after
        self::assertFalse($period->contains(strtotime('2026-04-01')));
    }

    public function testIsActiveWhenOpenAndContainsCurrent(): void
    {
        // Period spanning a wide range including "now"
        $period = new FiscalPeriod(
            id: 1,
            name: 'Current',
            startDate: time() - 86400,
            endDate: time() + 86400,
            status: PeriodStatus::Open,
        );

        self::assertTrue($period->isActive());
    }

    public function testIsActiveReturnsFalseWhenClosed(): void
    {
        $period = new FiscalPeriod(
            id: 1,
            name: 'Closed',
            startDate: time() - 86400,
            endDate: time() + 86400,
            status: PeriodStatus::Closed,
        );

        self::assertFalse($period->isActive());
    }

    public function testIsActiveReturnsFalseWhenOutOfRange(): void
    {
        $period = new FiscalPeriod(
            id: 1,
            name: 'Past',
            startDate: strtotime('2020-01-01'),
            endDate: strtotime('2020-03-31'),
            status: PeriodStatus::Open,
        );

        self::assertFalse($period->isActive());
    }

    public function testOverlapsTrue(): void
    {
        $p1 = $this->makePeriod(startDate: 100, endDate: 200);
        $p2 = $this->makePeriod(id: 2, startDate: 150, endDate: 250);

        self::assertTrue($p1->overlaps($p2));
        self::assertTrue($p2->overlaps($p1));
    }

    public function testOverlapsFalse(): void
    {
        $p1 = $this->makePeriod(startDate: 100, endDate: 200);
        $p2 = $this->makePeriod(id: 2, startDate: 201, endDate: 300);

        self::assertFalse($p1->overlaps($p2));
        self::assertFalse($p2->overlaps($p1));
    }

    public function testOverlapsBoundary(): void
    {
        $p1 = $this->makePeriod(startDate: 100, endDate: 200);
        $p2 = $this->makePeriod(id: 2, startDate: 200, endDate: 300);

        // Touching at boundary counts as overlap
        self::assertTrue($p1->overlaps($p2));
    }

    public function testStringable(): void
    {
        $period = $this->makePeriod(name: 'FY2026-Q2');
        self::assertSame('FY2026-Q2', (string) $period);
    }

    public function testJsonSerialize(): void
    {
        $period = $this->makePeriod(organizationId: 42);
        $json = json_encode($period, JSON_THROW_ON_ERROR);
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(1, $data['id']);
        self::assertSame('FY2026-Q1', $data['name']);
        self::assertSame(1, $data['status']); // PeriodStatus::Open->value
        self::assertSame(42, $data['organizationId']);
        self::assertArrayHasKey('startDate', $data);
        self::assertArrayHasKey('endDate', $data);
    }
}
