<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\ImportExport\ExportResult;

final class ExportResultTest extends TestCase
{
    public function testConstruction(): void
    {
        $result = new ExportResult(5, 0.3, 'csv', "id,name\n1,Alice\n");

        self::assertSame(5, $result->totalRows);
        self::assertSame('csv', $result->format);
        self::assertStringContainsString('Alice', $result->output);
    }

    public function testJsonSerialize(): void
    {
        $result = new ExportResult(3, 0.1, 'json', '[]');
        $json = $result->jsonSerialize();

        self::assertSame(3, $json['totalRows']);
        self::assertSame('json', $json['format']);
        self::assertSame('[]', $json['output']);
    }

    public function testJsonRoundTrip(): void
    {
        $result = new ExportResult(10, 1.5, 'csv', 'data');
        $encoded = json_encode($result, JSON_THROW_ON_ERROR);
        $decoded = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(10, $decoded['totalRows']);
        self::assertSame('csv', $decoded['format']);
    }

    public function testEmptyOutput(): void
    {
        $result = new ExportResult(0, 0.0, 'csv', '');

        self::assertSame(0, $result->totalRows);
        self::assertSame('', $result->output);
    }
}
