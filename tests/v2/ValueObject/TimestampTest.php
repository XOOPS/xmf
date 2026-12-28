<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\Timestamp;

#[CoversClass(Timestamp::class)]
final class TimestampTest extends TestCase
{
    #[Test]
    public function nowReturnsCurrentTime(): void
    {
        $before = time();
        $ts = Timestamp::now();
        $after = time();

        self::assertGreaterThanOrEqual($before, $ts->toUnix());
        self::assertLessThanOrEqual($after, $ts->toUnix());
    }

    #[Test]
    public function fromUnixRoundTrips(): void
    {
        $ts = Timestamp::fromUnix(1700000000);
        self::assertSame(1700000000, $ts->toUnix());
    }

    #[Test]
    public function fromStringParsesDatetime(): void
    {
        $ts = Timestamp::fromString('2025-01-15 12:00:00');
        self::assertSame('2025-01-15 12:00:00', $ts->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function fromStringThrowsOnInvalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Timestamp::fromString('not-a-date');
    }

    #[Test]
    public function fromDateTimeInterface(): void
    {
        $dt = new \DateTimeImmutable('2025-06-01 00:00:00');
        $ts = Timestamp::fromDateTime($dt);
        self::assertSame($dt->getTimestamp(), $ts->toUnix());
    }

    #[Test]
    public function toDateTimeReturnsImmutable(): void
    {
        $unix = 1700000000;
        $ts = Timestamp::fromUnix($unix);
        $dt = $ts->toDateTime();
        self::assertInstanceOf(\DateTimeImmutable::class, $dt);
        self::assertSame($unix, $dt->getTimestamp());
    }

    #[Test]
    public function formatWithCustomPattern(): void
    {
        $ts = Timestamp::fromUnix(0);
        // Epoch in UTC
        self::assertSame('1970', $ts->format('Y'));
    }

    #[Test]
    public function isPastAndIsFuture(): void
    {
        $past = Timestamp::fromUnix(1000);
        self::assertTrue($past->isPast());
        self::assertFalse($past->isFuture());

        $future = Timestamp::fromUnix(time() + 86400);
        self::assertFalse($future->isPast());
        self::assertTrue($future->isFuture());
    }

    #[Test]
    public function isAfterAndIsBefore(): void
    {
        $a = Timestamp::fromUnix(1000);
        $b = Timestamp::fromUnix(2000);

        self::assertTrue($b->isAfter($a));
        self::assertFalse($a->isAfter($b));
        self::assertTrue($a->isBefore($b));
        self::assertFalse($b->isBefore($a));
    }

    #[Test]
    public function diffInSeconds(): void
    {
        $a = Timestamp::fromUnix(1000);
        $b = Timestamp::fromUnix(3500);
        self::assertSame(2500, $a->diffInSeconds($b));
        self::assertSame(2500, $b->diffInSeconds($a)); // absolute
    }

    #[Test]
    public function diffInDays(): void
    {
        $a = Timestamp::fromUnix(0);
        $b = Timestamp::fromUnix(86400 * 3 + 100); // 3 days + 100 seconds
        self::assertSame(3, $a->diffInDays($b));
    }

    #[Test]
    public function addAndSubtract(): void
    {
        $ts = Timestamp::fromUnix(1000);
        $added = $ts->add(500);
        self::assertSame(1500, $added->toUnix());

        $subtracted = $ts->subtract(300);
        self::assertSame(700, $subtracted->toUnix());
    }

    #[Test]
    public function addAndSubtractAreImmutable(): void
    {
        $ts = Timestamp::fromUnix(1000);
        $ts->add(500);
        self::assertSame(1000, $ts->toUnix()); // unchanged
    }

    #[Test]
    public function equals(): void
    {
        $a = Timestamp::fromUnix(1000);
        $b = Timestamp::fromUnix(1000);
        $c = Timestamp::fromUnix(2000);

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    #[Test]
    public function toStringFormatsDefault(): void
    {
        $ts = Timestamp::fromUnix(0);
        $str = (string) $ts;
        // Should be 'Y-m-d H:i:s' format
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $str);
    }

    #[Test]
    public function jsonSerializeReturnsUnixInt(): void
    {
        $ts = Timestamp::fromUnix(1700000000);
        self::assertSame('1700000000', json_encode($ts));
    }
}
