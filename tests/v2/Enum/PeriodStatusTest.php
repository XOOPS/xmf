<?php

declare(strict_types=1);

namespace Xmf\Test\Enum;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\PeriodStatus;

final class PeriodStatusTest extends TestCase
{
    public function testAllCasesExist(): void
    {
        $cases = PeriodStatus::cases();
        self::assertCount(4, $cases);
    }

    public function testBackedValues(): void
    {
        self::assertSame(1, PeriodStatus::Open->value);
        self::assertSame(2, PeriodStatus::Closed->value);
        self::assertSame(3, PeriodStatus::Locked->value);
        self::assertSame(4, PeriodStatus::Archived->value);
    }

    public function testLabels(): void
    {
        self::assertSame('Open', PeriodStatus::Open->label());
        self::assertSame('Closed', PeriodStatus::Closed->label());
        self::assertSame('Locked', PeriodStatus::Locked->label());
        self::assertSame('Archived', PeriodStatus::Archived->label());
    }

    public function testIsWritable(): void
    {
        self::assertTrue(PeriodStatus::Open->isWritable());
        self::assertFalse(PeriodStatus::Closed->isWritable());
        self::assertFalse(PeriodStatus::Locked->isWritable());
        self::assertFalse(PeriodStatus::Archived->isWritable());
    }

    public function testCanReopen(): void
    {
        self::assertFalse(PeriodStatus::Open->canReopen());
        self::assertTrue(PeriodStatus::Closed->canReopen());
        self::assertFalse(PeriodStatus::Locked->canReopen());
        self::assertFalse(PeriodStatus::Archived->canReopen());
    }

    public function testFromValue(): void
    {
        self::assertSame(PeriodStatus::Open, PeriodStatus::from(1));
        self::assertSame(PeriodStatus::Locked, PeriodStatus::from(3));
    }

    public function testTryFromInvalid(): void
    {
        self::assertNull(PeriodStatus::tryFrom(99));
    }
}
