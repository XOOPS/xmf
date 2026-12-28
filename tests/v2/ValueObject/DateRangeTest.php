<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\DateRange;
use Xmf\ValueObject\Timestamp;

#[CoversClass(DateRange::class)]
final class DateRangeTest extends TestCase
{
    #[Test]
    public function constructValidRange(): void
    {
        $start = Timestamp::fromUnix(1000);
        $end = Timestamp::fromUnix(2000);
        $range = new DateRange($start, $end);

        self::assertTrue($range->getStart()->equals($start));
        self::assertTrue($range->getEnd()->equals($end));
    }

    #[Test]
    public function constructAllowsSameStartAndEnd(): void
    {
        $ts = Timestamp::fromUnix(1000);
        $range = new DateRange($ts, $ts);
        self::assertSame(0, $range->getDurationInSeconds());
    }

    #[Test]
    public function constructRejectsStartAfterEnd(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DateRange(Timestamp::fromUnix(2000), Timestamp::fromUnix(1000));
    }

    #[Test]
    public function createFactory(): void
    {
        $range = DateRange::create(Timestamp::fromUnix(100), Timestamp::fromUnix(200));
        self::assertSame(100, $range->getDurationInSeconds());
    }

    #[Test]
    public function fromUnixFactory(): void
    {
        $range = DateRange::fromUnix(1000, 2000);
        self::assertSame(1000, $range->getStart()->toUnix());
        self::assertSame(2000, $range->getEnd()->toUnix());
    }

    #[Test]
    public function todayCoversFullDay(): void
    {
        $range = DateRange::today();
        $now = Timestamp::now();
        self::assertTrue($range->contains($now));
        // Duration should be close to 86399 seconds (full day minus 1)
        self::assertGreaterThanOrEqual(86390, $range->getDurationInSeconds());
        self::assertLessThanOrEqual(86400, $range->getDurationInSeconds());
    }

    #[Test]
    public function thisMonthContainsNow(): void
    {
        $range = DateRange::thisMonth();
        self::assertTrue($range->contains(Timestamp::now()));
    }

    #[Test]
    public function thisYearContainsNow(): void
    {
        $range = DateRange::thisYear();
        self::assertTrue($range->contains(Timestamp::now()));
    }

    #[Test]
    public function containsChecksInclusive(): void
    {
        $range = DateRange::fromUnix(1000, 2000);

        self::assertTrue($range->contains(Timestamp::fromUnix(1000)));  // start boundary
        self::assertTrue($range->contains(Timestamp::fromUnix(1500)));  // middle
        self::assertTrue($range->contains(Timestamp::fromUnix(2000)));  // end boundary
        self::assertFalse($range->contains(Timestamp::fromUnix(999)));  // before
        self::assertFalse($range->contains(Timestamp::fromUnix(2001))); // after
    }

    #[Test]
    public function overlapsDetectsOverlap(): void
    {
        $a = DateRange::fromUnix(1000, 2000);
        $b = DateRange::fromUnix(1500, 2500);
        $c = DateRange::fromUnix(2001, 3000);
        $d = DateRange::fromUnix(2000, 3000); // touching at boundary

        self::assertTrue($a->overlaps($b));
        self::assertTrue($b->overlaps($a)); // symmetric
        self::assertFalse($a->overlaps($c));
        self::assertTrue($a->overlaps($d)); // touching counts as overlap
    }

    #[Test]
    public function getDurationInDays(): void
    {
        $range = DateRange::fromUnix(0, 86400 * 5);
        self::assertSame(5, $range->getDurationInDays());
    }

    #[Test]
    public function isPastAndIsFuture(): void
    {
        $pastRange = DateRange::fromUnix(100, 200);
        self::assertTrue($pastRange->isPast());
        self::assertFalse($pastRange->isFuture());

        $futureRange = DateRange::fromUnix(time() + 86400, time() + 172800);
        self::assertFalse($futureRange->isPast());
        self::assertTrue($futureRange->isFuture());
    }

    #[Test]
    public function isActiveForCurrentRange(): void
    {
        $activeRange = DateRange::fromUnix(time() - 100, time() + 100);
        self::assertTrue($activeRange->isActive());

        $pastRange = DateRange::fromUnix(100, 200);
        self::assertFalse($pastRange->isActive());
    }

    #[Test]
    public function equalsComparesStartAndEnd(): void
    {
        $a = DateRange::fromUnix(1000, 2000);
        $b = DateRange::fromUnix(1000, 2000);
        $c = DateRange::fromUnix(1000, 3000);

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    #[Test]
    public function toStringFormatsRange(): void
    {
        $range = DateRange::fromUnix(
            (int) strtotime('2026-01-01'),
            (int) strtotime('2026-12-31'),
        );
        self::assertSame('2026-01-01 to 2026-12-31', (string) $range);
    }

    #[Test]
    public function jsonSerializeReturnsArray(): void
    {
        $range = DateRange::fromUnix(1000, 2000);
        $json = json_encode($range);
        self::assertNotFalse($json);
        $decoded = json_decode($json, true);
        self::assertSame(['start' => 1000, 'end' => 2000], $decoded);
    }
}
