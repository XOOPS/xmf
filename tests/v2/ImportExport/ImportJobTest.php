<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\ImportExport\CsvFormat;
use Xmf\ImportExport\ImportJob;

final class ImportJobTest extends TestCase
{
    public function testGetIdReturnsUniqueString(): void
    {
        $job = new ImportJob(CsvFormat::class, 'data', 'persist.service');

        self::assertNotEmpty($job->getId());
        self::assertSame(32, strlen($job->getId())); // 16 bytes = 32 hex chars
    }

    public function testTwoJobsHaveDifferentIds(): void
    {
        $job1 = new ImportJob(CsvFormat::class, 'data1', 'svc1');
        $job2 = new ImportJob(CsvFormat::class, 'data2', 'svc2');

        self::assertNotSame($job1->getId(), $job2->getId());
    }

    public function testHandleCallsPersistCallback(): void
    {
        $persisted = [];

        $container = Container::getInstance();
        // Use a unique service ID to avoid collision with other tests
        $serviceId = 'test.import.persist.' . bin2hex(random_bytes(4));
        $container->factory($serviceId, static function () use (&$persisted): \Closure {
            return static function (array $row) use (&$persisted): bool {
                $persisted[] = $row;
                return true;
            };
        });

        $job = new ImportJob(CsvFormat::class, "id,name\n1,Alice\n", $serviceId);
        $job->handle($container);

        self::assertCount(1, $persisted);
        self::assertSame('Alice', $persisted[0]['name']);
    }

    public function testJobIsSerializable(): void
    {
        $job = new ImportJob(CsvFormat::class, "id\n1\n", 'svc');

        $serialized = serialize($job);
        $restored = unserialize($serialized);

        self::assertInstanceOf(ImportJob::class, $restored);
        self::assertSame($job->getId(), $restored->getId());
    }

    public function testQueuedJobAttribute(): void
    {
        $ref = new \ReflectionClass(ImportJob::class);
        $attrs = $ref->getAttributes(\Xmf\Queue\QueuedJob::class);

        self::assertCount(1, $attrs);

        $config = $attrs[0]->newInstance();
        self::assertSame('import', $config->queue);
        self::assertSame(300, $config->timeout);
    }
}
