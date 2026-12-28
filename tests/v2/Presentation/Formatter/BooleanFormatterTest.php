<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Formatter;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Formatter\BooleanFormatter;
use Xmf\Presentation\FormatterInterface;

final class BooleanFormatterTest extends TestCase
{
    public function testImplementsFormatterInterface(): void
    {
        $fmt = new BooleanFormatter();
        self::assertInstanceOf(FormatterInterface::class, $fmt);
    }

    public function testDefaultLabels(): void
    {
        $fmt = new BooleanFormatter();

        self::assertSame('Yes', $fmt->format(true)->text);
        self::assertSame('Yes', $fmt->format(1)->text);
        self::assertSame('No', $fmt->format(false)->text);
        self::assertSame('No', $fmt->format(0)->text);
        self::assertSame('No', $fmt->format(null)->text);
    }

    public function testCustomLabels(): void
    {
        $fmt = new BooleanFormatter('Active', 'Inactive');

        self::assertSame('Active', $fmt->format(1)->text);
        self::assertSame('Inactive', $fmt->format(0)->text);
    }
}
