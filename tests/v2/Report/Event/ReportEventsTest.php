<?php

declare(strict_types=1);

namespace Xmf\Test\Report\Event;

use PHPUnit\Framework\TestCase;
use Xmf\Report\Event\ReportGenerated;

final class ReportEventsTest extends TestCase
{
    public function testConstruction(): void
    {
        $event = new ReportGenerated(
            title: 'Monthly Sales',
            rowCount: 42,
            duration: 1.5,
            format: 'csv',
        );

        self::assertSame('Monthly Sales', $event->title);
        self::assertSame(42, $event->rowCount);
        self::assertSame(1.5, $event->duration);
        self::assertSame('csv', $event->format);
    }

    public function testIsReadonly(): void
    {
        $ref = new \ReflectionClass(ReportGenerated::class);
        self::assertTrue($ref->isReadOnly());
    }

    public function testIsFinal(): void
    {
        $ref = new \ReflectionClass(ReportGenerated::class);
        self::assertTrue($ref->isFinal());
    }
}
