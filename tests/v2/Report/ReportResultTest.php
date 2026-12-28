<?php

declare(strict_types=1);

namespace Xmf\Test\Report;

use PHPUnit\Framework\TestCase;
use Xmf\Report\ReportColumn;
use Xmf\Report\ReportResult;

final class ReportResultTest extends TestCase
{
    public function testConstruction(): void
    {
        $result = new ReportResult(
            title: 'Test Report',
            columns: [new ReportColumn('name', 'Name')],
            rows: [['name' => 'Alice'], ['name' => 'Bob']],
            summary: [],
            duration: 0.5,
            format: 'table',
        );

        self::assertSame('Test Report', $result->title);
        self::assertCount(1, $result->columns);
        self::assertCount(2, $result->rows);
        self::assertSame(0.5, $result->duration);
        self::assertSame('table', $result->format);
    }

    public function testGetRowCount(): void
    {
        $result = new ReportResult('T', [], [['a' => 1], ['a' => 2], ['a' => 3]], [], 0.1, 'table');
        self::assertSame(3, $result->getRowCount());
    }

    public function testGetRowCountEmpty(): void
    {
        $result = new ReportResult('T', [], [], [], 0.0, 'table');
        self::assertSame(0, $result->getRowCount());
    }

    public function testJsonSerialize(): void
    {
        $result = new ReportResult(
            title: 'Report',
            columns: [],
            rows: [['x' => 1]],
            summary: ['x' => 42],
            duration: 0.123,
            format: 'csv',
        );

        $json = json_encode($result, JSON_THROW_ON_ERROR);
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('Report', $data['title']);
        self::assertSame(1, $data['rowCount']);
        self::assertSame(42, $data['summary']['x']);
        self::assertSame('csv', $data['format']);
    }
}
