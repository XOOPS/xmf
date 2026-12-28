<?php

declare(strict_types=1);

namespace Xmf\Test\Time;

use PHPUnit\Framework\TestCase;
use Xmf\Time\UnixTimestamp;

/**
 * @covers \Xmf\Time\UnixTimestamp
 */
final class UnixTimestampTest extends TestCase
{
    // ---------------------------------------------------------------
    // now()
    // ---------------------------------------------------------------

    public function testNowReturnsCurrentTimestamp(): void
    {
        $before = time();
        $now = UnixTimestamp::now();
        $after = time();

        self::assertGreaterThanOrEqual($before, $now);
        self::assertLessThanOrEqual($after, $now);
    }

    // ---------------------------------------------------------------
    // addSeconds()
    // ---------------------------------------------------------------

    public function testAddSecondsWithBase(): void
    {
        $base = 1000000;
        self::assertSame(1003600, UnixTimestamp::addSeconds(3600, $base));
    }

    public function testAddSecondsNegative(): void
    {
        $base = 1000000;
        self::assertSame(913600, UnixTimestamp::addSeconds(-86400, $base));
    }

    public function testAddSecondsZero(): void
    {
        $base = 1000000;
        self::assertSame(1000000, UnixTimestamp::addSeconds(0, $base));
    }

    public function testAddSecondsWithoutBase(): void
    {
        $before = time() + 3600;
        $result = UnixTimestamp::addSeconds(3600);
        $after = time() + 3600;

        self::assertGreaterThanOrEqual($before, $result);
        self::assertLessThanOrEqual($after, $result);
    }

    // ---------------------------------------------------------------
    // normalize()
    // ---------------------------------------------------------------

    public function testNormalizeNull(): void
    {
        self::assertNull(UnixTimestamp::normalize(null));
    }

    public function testNormalizeEmptyString(): void
    {
        self::assertNull(UnixTimestamp::normalize(''));
    }

    public function testNormalizeZeroString(): void
    {
        self::assertNull(UnixTimestamp::normalize('0'));
    }

    public function testNormalizeZeroInt(): void
    {
        self::assertNull(UnixTimestamp::normalize(0));
    }

    public function testNormalizeValidInt(): void
    {
        self::assertSame(1709424000, UnixTimestamp::normalize(1709424000));
    }

    public function testNormalizeValidString(): void
    {
        self::assertSame(1709424000, UnixTimestamp::normalize('1709424000'));
    }

    public function testNormalizeFloat(): void
    {
        self::assertSame(1709424000, UnixTimestamp::normalize(1709424000.5));
    }

    public function testNormalizeNegativeInt(): void
    {
        self::assertSame(-100, UnixTimestamp::normalize(-100));
    }

    // ---------------------------------------------------------------
    // format()
    // ---------------------------------------------------------------

    public function testFormatDefaultFormat(): void
    {
        // Use a known timestamp
        $timestamp = mktime(14, 30, 0, 3, 3, 2026);
        self::assertNotFalse($timestamp);
        $result = UnixTimestamp::format($timestamp);
        self::assertSame('2026-03-03 14:30:00', $result);
    }

    public function testFormatCustomFormat(): void
    {
        $timestamp = mktime(0, 0, 0, 1, 15, 2026);
        self::assertNotFalse($timestamp);
        self::assertSame('2026-01-15', UnixTimestamp::format($timestamp, 'Y-m-d'));
    }

    // ---------------------------------------------------------------
    // isPast() / isFuture()
    // ---------------------------------------------------------------

    public function testIsPast(): void
    {
        self::assertTrue(UnixTimestamp::isPast(time() - 100));
        self::assertFalse(UnixTimestamp::isPast(time() + 100));
    }

    public function testIsFuture(): void
    {
        self::assertTrue(UnixTimestamp::isFuture(time() + 100));
        self::assertFalse(UnixTimestamp::isFuture(time() - 100));
    }
}
