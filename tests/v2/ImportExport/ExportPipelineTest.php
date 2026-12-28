<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\ImportExport\CsvFormat;
use Xmf\ImportExport\Event\ExportCompleted;
use Xmf\ImportExport\Event\ExportStarted;
use Xmf\ImportExport\ExportPipeline;
use Xmf\ImportExport\FieldMap;
use Xmf\ImportExport\JsonFormat;

final class ExportPipelineTest extends TestCase
{
    public function testBasicCsvExport(): void
    {
        $data = [
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'Bob'],
        ];

        $pipeline = new ExportPipeline(format: new CsvFormat());
        $result = $pipeline->run($data);

        self::assertSame(2, $result->totalRows);
        self::assertSame('csv', $result->format);
        self::assertStringContainsString('Alice', $result->output);
        self::assertStringContainsString('Bob', $result->output);
    }

    public function testBasicJsonExport(): void
    {
        $data = [
            ['id' => 1, 'name' => 'Alice'],
        ];

        $pipeline = new ExportPipeline(format: new JsonFormat());
        $result = $pipeline->run($data);

        self::assertSame(1, $result->totalRows);
        self::assertSame('json', $result->format);

        $decoded = json_decode($result->output, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Alice', $decoded[0]['name']);
    }

    public function testExportWithExtractCallback(): void
    {
        $entities = [
            (object) ['id' => 1, 'fullName' => 'Alice Smith', 'secret' => 'hidden'],
            (object) ['id' => 2, 'fullName' => 'Bob Jones', 'secret' => 'hidden'],
        ];

        $pipeline = new ExportPipeline(
            format: new JsonFormat(),
            extract: static fn(object $e): array => ['id' => $e->id, 'name' => $e->fullName],
        );

        $result = $pipeline->run($entities);

        self::assertSame(2, $result->totalRows);
        $decoded = json_decode($result->output, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Alice Smith', $decoded[0]['name']);
        self::assertArrayNotHasKey('secret', $decoded[0]);
    }

    public function testExportWithFieldMapping(): void
    {
        $data = [
            ['first_name' => 'Alice', 'last_name' => 'Smith'],
        ];

        $fieldMap = new FieldMap();
        $fieldMap->addMapping('first_name', 'First Name')
                 ->addMapping('last_name', 'Last Name');

        $pipeline = new ExportPipeline(
            format: new CsvFormat(),
            fieldMap: $fieldMap,
        );

        $result = $pipeline->run($data);

        self::assertStringContainsString('First Name', $result->output);
        self::assertStringContainsString('Last Name', $result->output);
    }

    public function testExportEmptyInput(): void
    {
        $pipeline = new ExportPipeline(format: new CsvFormat());
        $result = $pipeline->run([]);

        self::assertSame(0, $result->totalRows);
    }

    public function testExportDispatchesEvents(): void
    {
        $events = [];

        $provider = new ListenerProvider();
        $provider->addListener(ExportStarted::class, static function (ExportStarted $e) use (&$events): void {
            $events[] = $e;
        });
        $provider->addListener(ExportCompleted::class, static function (ExportCompleted $e) use (&$events): void {
            $events[] = $e;
        });

        $eventBus = new EventBus($provider);

        $pipeline = new ExportPipeline(
            format: new CsvFormat(),
            eventBus: $eventBus,
        );

        $pipeline->run([['id' => 1]]);

        self::assertCount(2, $events);
        self::assertInstanceOf(ExportStarted::class, $events[0]);
        self::assertInstanceOf(ExportCompleted::class, $events[1]);
        self::assertSame(1, $events[0]->totalRows);
    }

    public function testDurationIsPositive(): void
    {
        $pipeline = new ExportPipeline(format: new CsvFormat());
        $result = $pipeline->run([['id' => 1]]);

        self::assertGreaterThanOrEqual(0.0, $result->duration);
    }

    public function testExportWithArrayEntities(): void
    {
        $data = [
            ['id' => 1, 'name' => 'Alice'],
        ];

        $pipeline = new ExportPipeline(format: new JsonFormat());
        $result = $pipeline->run($data);

        $decoded = json_decode($result->output, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(1, $decoded[0]['id']);
    }

    public function testExportWithObjectCastFallback(): void
    {
        $entity = new \stdClass();
        $entity->id = 1;
        $entity->name = 'Test';

        $pipeline = new ExportPipeline(format: new JsonFormat());
        $result = $pipeline->run([$entity]);

        self::assertSame(1, $result->totalRows);
        $decoded = json_decode($result->output, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(1, $decoded[0]['id']);
    }

    public function testExportWithExtractAndFieldMap(): void
    {
        $entities = [
            (object) ['data' => ['a' => 1, 'b' => 2]],
        ];

        $fieldMap = new FieldMap();
        $fieldMap->addMapping('a', 'alpha');

        $pipeline = new ExportPipeline(
            format: new JsonFormat(),
            fieldMap: $fieldMap,
            extract: static fn(object $e): array => $e->data,
        );

        $result = $pipeline->run($entities);

        $decoded = json_decode($result->output, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(1, $decoded[0]['alpha']);
        self::assertSame(2, $decoded[0]['b']); // unmapped passthrough
    }
}
