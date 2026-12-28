<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\ImportExport\CsvFormat;
use Xmf\ImportExport\Event\ImportCompleted;
use Xmf\ImportExport\Event\ImportRowFailed;
use Xmf\ImportExport\Event\ImportStarted;
use Xmf\ImportExport\FieldMap;
use Xmf\ImportExport\ImportPipeline;
use Xmf\ImportExport\JsonFormat;
use Xmf\Validation\Rule\Required;
use Xmf\Validation\Validator;

final class ImportPipelineTest extends TestCase
{
    public function testBasicCsvImport(): void
    {
        $csv = "id,name\n1,Alice\n2,Bob\n";
        $persisted = [];

        $pipeline = new ImportPipeline(
            format: new CsvFormat(),
            persist: static function (array $row) use (&$persisted): bool {
                $persisted[] = $row;
                return true;
            },
        );

        $result = $pipeline->run($csv);

        self::assertSame(2, $result->totalRows);
        self::assertSame(2, $result->successCount);
        self::assertSame(0, $result->failureCount);
        self::assertFalse($result->hasErrors());
        self::assertSame('csv', $result->format);
        self::assertCount(2, $persisted);
    }

    public function testBasicJsonImport(): void
    {
        $json = '[{"id":1,"name":"Alice"}]';
        $persisted = [];

        $pipeline = new ImportPipeline(
            format: new JsonFormat(),
            persist: static function (array $row) use (&$persisted): bool {
                $persisted[] = $row;
                return true;
            },
        );

        $result = $pipeline->run($json);

        self::assertSame(1, $result->totalRows);
        self::assertSame(1, $result->successCount);
        self::assertSame('json', $result->format);
    }

    public function testImportWithFieldMapping(): void
    {
        $csv = "full_name,email_address\nAlice,alice@test.com\n";
        $persisted = [];

        $fieldMap = new FieldMap();
        $fieldMap->addMapping('full_name', 'name')
                 ->addMapping('email_address', 'email');

        $pipeline = new ImportPipeline(
            format: new CsvFormat(),
            fieldMap: $fieldMap,
            persist: static function (array $row) use (&$persisted): bool {
                $persisted[] = $row;
                return true;
            },
        );

        $result = $pipeline->run($csv);

        self::assertSame(1, $result->successCount);
        self::assertSame('Alice', $persisted[0]['name']);
        self::assertSame('alice@test.com', $persisted[0]['email']);
    }

    public function testImportWithValidation(): void
    {
        $csv = "name,email\n,alice@test.com\nBob,bob@test.com\n";

        $validator = new Validator();
        $validator->addRule('name', new Required());

        $pipeline = new ImportPipeline(
            format: new CsvFormat(),
            validator: $validator,
            persist: static fn(array $row): bool => true,
        );

        $result = $pipeline->run($csv);

        self::assertSame(2, $result->totalRows);
        self::assertSame(1, $result->successCount);
        self::assertSame(1, $result->failureCount);
        self::assertTrue($result->hasErrors());
        self::assertCount(1, $result->errors);
        self::assertSame(0, $result->errors[0]->rowIndex);
    }

    public function testImportWithPersistFailure(): void
    {
        $csv = "id,name\n1,Alice\n2,Bob\n";
        $callCount = 0;

        $pipeline = new ImportPipeline(
            format: new CsvFormat(),
            persist: static function (array $row) use (&$callCount): bool {
                $callCount++;
                return $callCount !== 2; // second row fails
            },
        );

        $result = $pipeline->run($csv);

        self::assertSame(2, $result->totalRows);
        self::assertSame(1, $result->successCount);
        self::assertSame(1, $result->failureCount);
    }

    public function testImportWithoutPersistCallback(): void
    {
        $csv = "id,name\n1,Alice\n";

        $pipeline = new ImportPipeline(format: new CsvFormat());

        $result = $pipeline->run($csv);

        self::assertSame(1, $result->totalRows);
        self::assertSame(1, $result->successCount);
    }

    public function testImportEmptyInput(): void
    {
        $pipeline = new ImportPipeline(format: new CsvFormat());

        $result = $pipeline->run('');

        self::assertSame(0, $result->totalRows);
        self::assertSame(0, $result->successCount);
        self::assertSame(0, $result->failureCount);
    }

    public function testImportDispatchesEvents(): void
    {
        $csv = "name\nAlice\n\n";
        $events = [];

        $provider = new ListenerProvider();
        $provider->addListener(ImportStarted::class, static function (ImportStarted $e) use (&$events): void {
            $events[] = $e;
        });
        $provider->addListener(ImportCompleted::class, static function (ImportCompleted $e) use (&$events): void {
            $events[] = $e;
        });

        $eventBus = new EventBus($provider);

        $validator = new Validator();
        $validator->addRule('name', new Required());

        $pipeline = new ImportPipeline(
            format: new CsvFormat(),
            validator: $validator,
            persist: static fn(array $row): bool => true,
            eventBus: $eventBus,
        );

        $pipeline->run($csv);

        self::assertCount(2, $events);
        self::assertInstanceOf(ImportStarted::class, $events[0]);
        self::assertInstanceOf(ImportCompleted::class, $events[1]);
        self::assertSame('csv', $events[0]->format);
    }

    public function testImportRowFailedEventDispatched(): void
    {
        $csv = "name,extra\n,value\n";
        $failEvents = [];

        $provider = new ListenerProvider();
        $provider->addListener(ImportRowFailed::class, static function (ImportRowFailed $e) use (&$failEvents): void {
            $failEvents[] = $e;
        });

        $eventBus = new EventBus($provider);
        $validator = new Validator();
        $validator->addRule('name', new Required());

        $pipeline = new ImportPipeline(
            format: new CsvFormat(),
            validator: $validator,
            eventBus: $eventBus,
        );

        $pipeline->run($csv);

        self::assertCount(1, $failEvents);
        self::assertSame(0, $failEvents[0]->rowIndex);
        self::assertSame('csv', $failEvents[0]->format);
    }

    public function testDurationIsPositive(): void
    {
        $csv = "id\n1\n";

        $pipeline = new ImportPipeline(format: new CsvFormat());
        $result = $pipeline->run($csv);

        self::assertGreaterThanOrEqual(0.0, $result->duration);
    }

    public function testImportWithFieldMapAndDefaults(): void
    {
        $csv = "name\nAlice\n";
        $persisted = [];

        $fieldMap = new FieldMap();
        $fieldMap->addDefault('status', 'active');

        $pipeline = new ImportPipeline(
            format: new CsvFormat(),
            fieldMap: $fieldMap,
            persist: static function (array $row) use (&$persisted): bool {
                $persisted[] = $row;
                return true;
            },
        );

        $pipeline->run($csv);

        self::assertSame('active', $persisted[0]['status']);
    }
}
