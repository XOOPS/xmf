<?php

declare(strict_types=1);

namespace Xmf\Test\Scheduler;

use PHPUnit\Framework\TestCase;
use Xmf\Scheduler\CronMatcher;

/**
 * @covers \Xmf\Scheduler\CronMatcher
 */
final class CronMatcherTest extends TestCase
{
    private CronMatcher $matcher;

    protected function setUp(): void
    {
        $this->matcher = new CronMatcher();
    }

    private function at(string $datetime): \DateTimeImmutable
    {
        return new \DateTimeImmutable($datetime);
    }

    // ---------------------------------------------------------------
    // Wildcard (*)
    // ---------------------------------------------------------------

    public function testEveryMinuteMatchesAnyTime(): void
    {
        self::assertTrue($this->matcher->isDue('* * * * *', $this->at('2026-03-03 14:30:00')));
        self::assertTrue($this->matcher->isDue('* * * * *', $this->at('2026-01-01 00:00:00')));
    }

    // ---------------------------------------------------------------
    // Literal values
    // ---------------------------------------------------------------

    public function testExactMinuteMatches(): void
    {
        self::assertTrue($this->matcher->isDue('30 * * * *', $this->at('2026-03-03 14:30:00')));
        self::assertFalse($this->matcher->isDue('30 * * * *', $this->at('2026-03-03 14:31:00')));
    }

    public function testExactHourMatches(): void
    {
        self::assertTrue($this->matcher->isDue('0 14 * * *', $this->at('2026-03-03 14:00:00')));
        self::assertFalse($this->matcher->isDue('0 14 * * *', $this->at('2026-03-03 15:00:00')));
    }

    public function testExactDayMatches(): void
    {
        self::assertTrue($this->matcher->isDue('0 0 3 * *', $this->at('2026-03-03 00:00:00')));
        self::assertFalse($this->matcher->isDue('0 0 3 * *', $this->at('2026-03-04 00:00:00')));
    }

    public function testExactMonthMatches(): void
    {
        self::assertTrue($this->matcher->isDue('0 0 1 3 *', $this->at('2026-03-01 00:00:00')));
        self::assertFalse($this->matcher->isDue('0 0 1 3 *', $this->at('2026-04-01 00:00:00')));
    }

    public function testExactWeekdayMatches(): void
    {
        // 2026-03-03 is a Tuesday (weekday = 2)
        self::assertTrue($this->matcher->isDue('0 0 * * 2', $this->at('2026-03-03 00:00:00')));
        self::assertFalse($this->matcher->isDue('0 0 * * 3', $this->at('2026-03-03 00:00:00')));
    }

    public function testSundayIsZero(): void
    {
        // 2026-03-01 is a Sunday (weekday = 0)
        self::assertTrue($this->matcher->isDue('0 0 * * 0', $this->at('2026-03-01 00:00:00')));
    }

    // ---------------------------------------------------------------
    // Step (*/n)
    // ---------------------------------------------------------------

    public function testEveryFiveMinutes(): void
    {
        self::assertTrue($this->matcher->isDue('*/5 * * * *', $this->at('2026-03-03 14:00:00')));
        self::assertTrue($this->matcher->isDue('*/5 * * * *', $this->at('2026-03-03 14:05:00')));
        self::assertTrue($this->matcher->isDue('*/5 * * * *', $this->at('2026-03-03 14:55:00')));
        self::assertFalse($this->matcher->isDue('*/5 * * * *', $this->at('2026-03-03 14:03:00')));
    }

    public function testEveryTwoHours(): void
    {
        self::assertTrue($this->matcher->isDue('0 */2 * * *', $this->at('2026-03-03 00:00:00')));
        self::assertTrue($this->matcher->isDue('0 */2 * * *', $this->at('2026-03-03 02:00:00')));
        self::assertFalse($this->matcher->isDue('0 */2 * * *', $this->at('2026-03-03 01:00:00')));
    }

    // ---------------------------------------------------------------
    // Range (a-b)
    // ---------------------------------------------------------------

    public function testMinuteRange(): void
    {
        self::assertTrue($this->matcher->isDue('10-20 * * * *', $this->at('2026-03-03 14:15:00')));
        self::assertTrue($this->matcher->isDue('10-20 * * * *', $this->at('2026-03-03 14:10:00')));
        self::assertTrue($this->matcher->isDue('10-20 * * * *', $this->at('2026-03-03 14:20:00')));
        self::assertFalse($this->matcher->isDue('10-20 * * * *', $this->at('2026-03-03 14:09:00')));
        self::assertFalse($this->matcher->isDue('10-20 * * * *', $this->at('2026-03-03 14:21:00')));
    }

    public function testHourRange(): void
    {
        // Business hours: 9-17
        self::assertTrue($this->matcher->isDue('0 9-17 * * *', $this->at('2026-03-03 09:00:00')));
        self::assertTrue($this->matcher->isDue('0 9-17 * * *', $this->at('2026-03-03 17:00:00')));
        self::assertFalse($this->matcher->isDue('0 9-17 * * *', $this->at('2026-03-03 08:00:00')));
        self::assertFalse($this->matcher->isDue('0 9-17 * * *', $this->at('2026-03-03 18:00:00')));
    }

    // ---------------------------------------------------------------
    // Range with step (a-b/n)
    // ---------------------------------------------------------------

    public function testRangeWithStep(): void
    {
        // Every 10 minutes between minute 0 and 30
        self::assertTrue($this->matcher->isDue('0-30/10 * * * *', $this->at('2026-03-03 14:00:00')));
        self::assertTrue($this->matcher->isDue('0-30/10 * * * *', $this->at('2026-03-03 14:10:00')));
        self::assertTrue($this->matcher->isDue('0-30/10 * * * *', $this->at('2026-03-03 14:20:00')));
        self::assertTrue($this->matcher->isDue('0-30/10 * * * *', $this->at('2026-03-03 14:30:00')));
        self::assertFalse($this->matcher->isDue('0-30/10 * * * *', $this->at('2026-03-03 14:05:00')));
        self::assertFalse($this->matcher->isDue('0-30/10 * * * *', $this->at('2026-03-03 14:40:00')));
    }

    // ---------------------------------------------------------------
    // List (a,b,c)
    // ---------------------------------------------------------------

    public function testMinuteList(): void
    {
        self::assertTrue($this->matcher->isDue('0,15,30,45 * * * *', $this->at('2026-03-03 14:15:00')));
        self::assertTrue($this->matcher->isDue('0,15,30,45 * * * *', $this->at('2026-03-03 14:45:00')));
        self::assertFalse($this->matcher->isDue('0,15,30,45 * * * *', $this->at('2026-03-03 14:10:00')));
    }

    public function testWeekdayList(): void
    {
        // Mon-Fri (1,2,3,4,5)
        self::assertTrue($this->matcher->isDue('0 9 * * 1,2,3,4,5', $this->at('2026-03-03 09:00:00'))); // Tue
        self::assertFalse($this->matcher->isDue('0 9 * * 1,2,3,4,5', $this->at('2026-03-01 09:00:00'))); // Sun
    }

    // ---------------------------------------------------------------
    // Combined expressions
    // ---------------------------------------------------------------

    public function testMondayAt9am(): void
    {
        // 2026-03-02 is Monday
        self::assertTrue($this->matcher->isDue('0 9 * * 1', $this->at('2026-03-02 09:00:00')));
        self::assertFalse($this->matcher->isDue('0 9 * * 1', $this->at('2026-03-02 10:00:00')));
        self::assertFalse($this->matcher->isDue('0 9 * * 1', $this->at('2026-03-03 09:00:00')));
    }

    public function testFirstOfEveryMonth(): void
    {
        self::assertTrue($this->matcher->isDue('0 0 1 * *', $this->at('2026-03-01 00:00:00')));
        self::assertTrue($this->matcher->isDue('0 0 1 * *', $this->at('2026-04-01 00:00:00')));
        self::assertFalse($this->matcher->isDue('0 0 1 * *', $this->at('2026-03-02 00:00:00')));
    }

    public function testMidnightDaily(): void
    {
        self::assertTrue($this->matcher->isDue('0 0 * * *', $this->at('2026-03-03 00:00:00')));
        self::assertFalse($this->matcher->isDue('0 0 * * *', $this->at('2026-03-03 00:01:00')));
    }

    public function testRestrictedDayOfMonthAndWeekdayUseStandardOrSemantics(): void
    {
        // March 2, 2026 is Monday: the weekday matches even though day-of-month does not.
        self::assertTrue($this->matcher->isDue('0 0 1 * 1', $this->at('2026-03-02 00:00:00')));

        // March 1, 2026 is Sunday: the day-of-month matches even though weekday does not.
        self::assertTrue($this->matcher->isDue('0 0 1 * 1', $this->at('2026-03-01 00:00:00')));

        self::assertFalse($this->matcher->isDue('0 0 1 * 1', $this->at('2026-03-03 00:00:00')));
    }

    // ---------------------------------------------------------------
    // Error handling
    // ---------------------------------------------------------------

    public function testInvalidExpressionTooFewFields(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must have exactly 5 fields');
        $this->matcher->isDue('* * *', $this->at('2026-03-03 00:00:00'));
    }

    public function testInvalidExpressionTooManyFields(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->matcher->isDue('* * * * * *', $this->at('2026-03-03 00:00:00'));
    }

    public function testInvalidMinuteOutOfRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('outside the allowed range');
        $this->matcher->isDue('60 * * * *', $this->at('2026-03-03 00:00:00'));
    }

    public function testInvalidHourOutOfRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->matcher->isDue('0 25 * * *', $this->at('2026-03-03 00:00:00'));
    }

    public function testInvalidDayOutOfRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->matcher->isDue('0 0 32 * *', $this->at('2026-03-03 00:00:00'));
    }

    public function testInvalidMonthOutOfRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        // Day must match literal 1 so the month field is actually evaluated
        $this->matcher->isDue('0 0 1 13 *', $this->at('2026-03-01 00:00:00'));
    }

    public function testInvalidWeekdayOutOfRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->matcher->isDue('0 0 * * 7', $this->at('2026-03-03 00:00:00'));
    }

    public function testInvalidStepZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('step');
        $this->matcher->isDue('*/0 * * * *', $this->at('2026-03-03 00:00:00'));
    }

    public function testInvalidFieldValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->matcher->isDue('abc * * * *', $this->at('2026-03-03 00:00:00'));
    }
}
