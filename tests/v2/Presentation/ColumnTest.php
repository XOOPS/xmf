<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Cell;
use Xmf\Presentation\Column;
use Xmf\Presentation\FormatterInterface;

final class ColumnTest extends TestCase
{
    public function testBasicProperties(): void
    {
        $col = new Column('title', 'Title', sortable: true);

        self::assertSame('title', $col->key);
        self::assertSame('Title', $col->label);
        self::assertTrue($col->sortable);
        self::assertNull($col->formatter);
    }

    public function testDefaultSortableIsFalse(): void
    {
        $col = new Column('id', 'ID');
        self::assertFalse($col->sortable);
    }

    public function testFormatLeavesTheTextToTheTemplate(): void
    {
        $col = new Column('title', 'Title');
        $result = $col->format('<script>alert(1)</script>');

        // Cells are plain text; the template escapes them.
        self::assertSame('<script>alert(1)</script>', $result->text);
    }

    public function testFormatUsesFormatter(): void
    {
        $formatter = new class implements FormatterInterface {
            public function format(mixed $value, array $row = []): Cell
            {
                return Cell::text('FORMATTED:' . (string) $value);
            }
        };

        $col = new Column('status', 'Status', formatter: $formatter);
        self::assertSame('FORMATTED:active', $col->format('active')->text);
    }

    public function testFormatPassesRowToFormatter(): void
    {
        $formatter = new class implements FormatterInterface {
            public function format(mixed $value, array $row = []): Cell
            {
                return Cell::text((string) $value . ':' . ($row['id'] ?? '?'));
            }
        };

        $col = new Column('name', 'Name', formatter: $formatter);
        self::assertSame('Alice:42', $col->format('Alice', ['id' => '42', 'name' => 'Alice'])->text);
    }

    public function testFactoriesForNumbersAndLongTexts(): void
    {
        self::assertSame('1,235', Column::number('n', 'N')->format('1234.6')->text);
        self::assertSame('0.00', Column::number('n', 'N', 2)->format('none')->text);
        self::assertSame('€1,234.50', Column::currency('p', 'P', '€')->format(1234.5)->text);
        self::assertSame('Grüß…', Column::truncate('t', 'T', 4)->format('<b>Grüße</b>')->text);
        self::assertSame('kurz', Column::truncate('t', 'T', 4)->format('kurz')->text);
        self::assertMatchesRegularExpression('/^\d{4}-\d\d-\d\d \d\d:\d\d$/', Column::datetime('d', 'D')->format(1705276800)->text);
    }
}
