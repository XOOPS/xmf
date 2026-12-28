<?php

declare(strict_types=1);

namespace Xmf\Test\Report;

use PHPUnit\Framework\TestCase;
use Xmf\Report\HtmlTableFormat;

final class HtmlTableFormatTest extends TestCase
{
    public function testWriteBasicTable(): void
    {
        $format = new HtmlTableFormat();
        $rows = [
            ['name' => 'Alice', 'age' => 30],
            ['name' => 'Bob', 'age' => 25],
        ];

        $html = $format->write($rows);

        self::assertStringContainsString('<table class="xmf-report">', $html);
        self::assertStringContainsString('<th>name</th>', $html);
        self::assertStringContainsString('<th>age</th>', $html);
        self::assertStringContainsString('<td>Alice</td>', $html);
        self::assertStringContainsString('<td>30</td>', $html);
        self::assertStringContainsString('</thead>', $html);
        self::assertStringContainsString('</tbody>', $html);
    }

    public function testWriteEmptyRows(): void
    {
        $format = new HtmlTableFormat();
        $html = $format->write([]);

        self::assertSame('<table class="xmf-report"></table>', $html);
    }

    public function testCustomTableClass(): void
    {
        $format = new HtmlTableFormat(tableClass: 'custom-class');
        $html = $format->write([['x' => 1]]);

        self::assertStringContainsString('class="custom-class"', $html);
    }

    public function testHtmlEscaping(): void
    {
        $format = new HtmlTableFormat();
        $html = $format->write([['data' => '<script>alert("xss")</script>']]);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testNoEscaping(): void
    {
        $format = new HtmlTableFormat(escapeHtml: false);
        $html = $format->write([['data' => '<b>bold</b>']]);

        self::assertStringContainsString('<b>bold</b>', $html);
    }

    public function testBooleanValues(): void
    {
        $format = new HtmlTableFormat();
        $html = $format->write([['active' => true, 'deleted' => false]]);

        self::assertStringContainsString('<td>Yes</td>', $html);
        self::assertStringContainsString('<td>No</td>', $html);
    }

    public function testNullValues(): void
    {
        $format = new HtmlTableFormat();
        $html = $format->write([['value' => null]]);

        self::assertStringContainsString('<td></td>', $html);
    }

    public function testName(): void
    {
        $format = new HtmlTableFormat();
        self::assertSame('html', $format->name());
    }

    public function testReadThrows(): void
    {
        $this->expectException(\BadMethodCallException::class);

        $format = new HtmlTableFormat();
        $format->read('<table></table>');
    }
}
