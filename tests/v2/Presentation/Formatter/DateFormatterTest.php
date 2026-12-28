<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Formatter;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Formatter\DateFormatter;
use Xmf\Presentation\FormatterInterface;

final class DateFormatterTest extends TestCase
{
    public function testImplementsFormatterInterface(): void
    {
        $fmt = new DateFormatter();
        self::assertInstanceOf(FormatterInterface::class, $fmt);
    }

    public function testFormatsTimestamp(): void
    {
        $fmt = new DateFormatter('Y-m-d');
        // 2024-01-15 00:00:00 UTC = 1705276800
        $result = $fmt->format(1705276800)->text;

        // Just check it produces a date-like string (timezone-independent)
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $result);
    }

    public function testZeroMeansNoDateAndNot1970(): void
    {
        $fmt = new DateFormatter();
        self::assertSame('—', $fmt->format(0)->text);
        self::assertSame('—', $fmt->format('0')->text);
    }

    public function testCustomFormat(): void
    {
        $fmt = new DateFormatter('d/m/Y');
        $result = $fmt->format(1705276800)->text;

        self::assertMatchesRegularExpression('#^\d{2}/\d{2}/\d{4}$#', $result);
    }
}
