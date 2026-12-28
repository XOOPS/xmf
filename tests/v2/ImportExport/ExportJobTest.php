<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\ImportExport\CsvFormat;
use Xmf\ImportExport\ExportJob;
use Xmf\ImportExport\ExportResult;

final class ExportJobTest extends TestCase
{
    public function testGetIdReturnsUniqueString(): void
    {
        $job = new ExportJob(CsvFormat::class, 'source.service', 'result.key');

        self::assertNotEmpty($job->getId());
        self::assertSame(32, strlen($job->getId()));
    }

    public function testTwoJobsHaveDifferentIds(): void
    {
        $job1 = new ExportJob(CsvFormat::class, 'svc1', 'key1');
        $job2 = new ExportJob(CsvFormat::class, 'svc2', 'key2');

        self::assertNotSame($job1->getId(), $job2->getId());
    }

    public function testHandleExportsAndStoresResult(): void
    {
        $container = Container::getInstance();
        $entityKey = 'test.export.entities.' . bin2hex(random_bytes(4));
        $resultKey = 'test.export.result.' . bin2hex(random_bytes(4));

        $container->factory($entityKey, static fn(): array => [
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'Bob'],
        ]);

        $job = new ExportJob(CsvFormat::class, $entityKey, $resultKey);
        $job->handle($container);

        /** @var ExportResult $result */
        $result = $container->get($resultKey);

        self::assertInstanceOf(ExportResult::class, $result);
        self::assertSame(2, $result->totalRows);
        self::assertStringContainsString('Alice', $result->output);
    }

    public function testJobIsSerializable(): void
    {
        $job = new ExportJob(CsvFormat::class, 'svc', 'key');

        $serialized = serialize($job);
        $restored = unserialize($serialized);

        self::assertInstanceOf(ExportJob::class, $restored);
        self::assertSame($job->getId(), $restored->getId());
    }

    public function testQueuedJobAttribute(): void
    {
        $ref = new \ReflectionClass(ExportJob::class);
        $attrs = $ref->getAttributes(\Xmf\Queue\QueuedJob::class);

        self::assertCount(1, $attrs);

        $config = $attrs[0]->newInstance();
        self::assertSame('export', $config->queue);
        self::assertSame(300, $config->timeout);
    }
}
