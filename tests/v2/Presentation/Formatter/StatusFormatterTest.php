<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Formatter;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Formatter\StatusFormatter;
use Xmf\Presentation\FormatterInterface;

final class StatusFormatterTest extends TestCase
{
    public function testImplementsFormatterInterface(): void
    {
        $fmt = new StatusFormatter([]);
        self::assertInstanceOf(FormatterInterface::class, $fmt);
    }

    public function testFormatsKnownStatus(): void
    {
        $fmt = new StatusFormatter([
            'draft' => ['label' => 'Draft', 'variant' => 'warning'],
            'published' => ['label' => 'Published', 'variant' => 'success'],
        ]);

        self::assertSame(['Draft', 'warning'], [$fmt->format('draft')->text, $fmt->format('draft')->variant]);
        self::assertSame(['Published', 'success'], [$fmt->format('published')->text, $fmt->format('published')->variant]);
    }

    public function testUnknownStatusIsShownAsText(): void
    {
        $fmt = new StatusFormatter([
            'active' => ['label' => 'Active', 'variant' => 'green'],
        ]);

        self::assertSame('unknown', $fmt->format('unknown')->text);
        self::assertSame('<script>', $fmt->format('<script>')->text, 'The template escapes the text.');
    }

    public function testIntegerKeys(): void
    {
        $fmt = new StatusFormatter([
            0 => ['label' => 'Inactive', 'variant' => 'red'],
            1 => ['label' => 'Active', 'variant' => 'green'],
        ]);

        self::assertSame(['Active', 'green'], [$fmt->format(1)->text, $fmt->format(1)->variant]);
        self::assertSame(['Inactive', 'red'], [$fmt->format(0)->text, $fmt->format(0)->variant]);
    }
}
