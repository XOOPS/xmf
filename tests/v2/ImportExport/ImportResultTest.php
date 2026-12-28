<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\ImportExport\ImportResult;
use Xmf\ImportExport\RowError;
use Xmf\Validation\ConstraintViolation;
use Xmf\Validation\ValidationResult;

final class ImportResultTest extends TestCase
{
    public function testSuccessfulImport(): void
    {
        $result = new ImportResult(10, 10, 0, [], 0.5, 'csv');

        self::assertSame(10, $result->totalRows);
        self::assertSame(10, $result->successCount);
        self::assertSame(0, $result->failureCount);
        self::assertSame([], $result->errors);
        self::assertFalse($result->hasErrors());
        self::assertSame('csv', $result->format);
    }

    public function testImportWithErrors(): void
    {
        $violation = new ConstraintViolation('name', 'Required', 'required');
        $rowError = new RowError(2, new ValidationResult([$violation]), ['name' => '']);

        $result = new ImportResult(5, 4, 1, [$rowError], 1.2, 'json');

        self::assertTrue($result->hasErrors());
        self::assertSame(1, $result->failureCount);
        self::assertCount(1, $result->errors);
    }

    public function testJsonSerialize(): void
    {
        $result = new ImportResult(3, 2, 1, [], 0.1, 'csv');
        $json = $result->jsonSerialize();

        self::assertSame(3, $json['totalRows']);
        self::assertSame(2, $json['successCount']);
        self::assertSame(1, $json['failureCount']);
        self::assertSame('csv', $json['format']);
        self::assertIsArray($json['errors']);
    }

    public function testJsonRoundTrip(): void
    {
        $result = new ImportResult(10, 8, 2, [], 0.5, 'csv');
        $encoded = json_encode($result, JSON_THROW_ON_ERROR);
        $decoded = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(10, $decoded['totalRows']);
        self::assertSame(8, $decoded['successCount']);
    }

    public function testDuration(): void
    {
        $result = new ImportResult(0, 0, 0, [], 3.14, 'csv');

        self::assertEqualsWithDelta(3.14, $result->duration, 0.001);
    }
}
