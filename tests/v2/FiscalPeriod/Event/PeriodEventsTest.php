<?php

declare(strict_types=1);

namespace Xmf\Test\FiscalPeriod\Event;

use PHPUnit\Framework\TestCase;
use Xmf\FiscalPeriod\Event\PeriodClosed;
use Xmf\FiscalPeriod\Event\PeriodOpened;

final class PeriodEventsTest extends TestCase
{
    public function testPeriodClosedConstruction(): void
    {
        $event = new PeriodClosed(
            periodId: 42,
            periodName: 'FY2026-Q1',
            closedBy: 1,
            closedAt: 1700000000,
        );

        self::assertSame(42, $event->periodId);
        self::assertSame('FY2026-Q1', $event->periodName);
        self::assertSame(1, $event->closedBy);
        self::assertSame(1700000000, $event->closedAt);
    }

    public function testPeriodOpenedConstruction(): void
    {
        $event = new PeriodOpened(
            periodId: 7,
            periodName: 'FY2026-Q2',
            openedBy: 3,
            openedAt: 1700100000,
        );

        self::assertSame(7, $event->periodId);
        self::assertSame('FY2026-Q2', $event->periodName);
        self::assertSame(3, $event->openedBy);
        self::assertSame(1700100000, $event->openedAt);
    }

    public function testEventsAreReadonly(): void
    {
        $closed = new \ReflectionClass(PeriodClosed::class);
        self::assertTrue($closed->isReadOnly());

        $opened = new \ReflectionClass(PeriodOpened::class);
        self::assertTrue($opened->isReadOnly());
    }
}
