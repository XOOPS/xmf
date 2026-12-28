<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport\Event;

use PHPUnit\Framework\TestCase;
use Xmf\ImportExport\Event\ExportCompleted;
use Xmf\ImportExport\Event\ExportStarted;
use Xmf\ImportExport\Event\ImportCompleted;
use Xmf\ImportExport\Event\ImportRowFailed;
use Xmf\ImportExport\Event\ImportStarted;

final class ImportExportEventsTest extends TestCase
{
    public function testImportStarted(): void
    {
        $event = new ImportStarted('csv', 100);

        self::assertSame('csv', $event->format);
        self::assertSame(100, $event->totalRows);
    }

    public function testImportCompleted(): void
    {
        $event = new ImportCompleted('json', 50, 45, 5, 1.23);

        self::assertSame('json', $event->format);
        self::assertSame(50, $event->totalRows);
        self::assertSame(45, $event->successCount);
        self::assertSame(5, $event->failureCount);
        self::assertEqualsWithDelta(1.23, $event->duration, 0.001);
    }

    public function testImportRowFailed(): void
    {
        $event = new ImportRowFailed(7, 'csv', 'Name is required');

        self::assertSame(7, $event->rowIndex);
        self::assertSame('csv', $event->format);
        self::assertSame('Name is required', $event->firstError);
    }

    public function testExportStarted(): void
    {
        $event = new ExportStarted('csv', 200);

        self::assertSame('csv', $event->format);
        self::assertSame(200, $event->totalRows);
    }

    public function testExportCompleted(): void
    {
        $event = new ExportCompleted('json', 150, 2.5);

        self::assertSame('json', $event->format);
        self::assertSame(150, $event->totalRows);
        self::assertEqualsWithDelta(2.5, $event->duration, 0.001);
    }

    public function testEventsAreReadonly(): void
    {
        $ref = new \ReflectionClass(ImportStarted::class);
        self::assertTrue($ref->isReadOnly());
        self::assertTrue($ref->isFinal());

        $ref = new \ReflectionClass(ImportCompleted::class);
        self::assertTrue($ref->isReadOnly());

        $ref = new \ReflectionClass(ImportRowFailed::class);
        self::assertTrue($ref->isReadOnly());

        $ref = new \ReflectionClass(ExportStarted::class);
        self::assertTrue($ref->isReadOnly());

        $ref = new \ReflectionClass(ExportCompleted::class);
        self::assertTrue($ref->isReadOnly());
    }
}
