<?php

declare(strict_types=1);

namespace Xmf\Test\Audit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Audit\Event\AuditRecorded;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;

#[CoversClass(AuditRecorded::class)]
final class EventTest extends TestCase
{
    #[Test]
    public function auditRecordedStoresAllProperties(): void
    {
        $event = new AuditRecorded(
            actorId: 42,
            entityType: 'article',
            entityId: 100,
            action: 'update',
            module: 'publisher',
            createdAt: 1700000000,
        );

        self::assertSame(42, $event->actorId);
        self::assertSame('article', $event->entityType);
        self::assertSame(100, $event->entityId);
        self::assertSame('update', $event->action);
        self::assertSame('publisher', $event->module);
        self::assertSame(1700000000, $event->createdAt);
    }

    #[Test]
    public function classIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(AuditRecorded::class);
        self::assertTrue($ref->isFinal());
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function eventBusRoundTrip(): void
    {
        $provider = new ListenerProvider();
        $bus = new EventBus($provider);

        $captured = null;
        $provider->addListener(AuditRecorded::class, function (AuditRecorded $event) use (&$captured): void {
            $captured = $event;
        });

        $event = new AuditRecorded(
            actorId: 10,
            entityType: 'category',
            entityId: 5,
            action: 'create',
            module: 'blog',
            createdAt: 1700000100,
        );

        $bus->dispatch($event);

        self::assertNotNull($captured);
        self::assertSame(10, $captured->actorId);
        self::assertSame('category', $captured->entityType);
        self::assertSame(5, $captured->entityId);
        self::assertSame('create', $captured->action);
        self::assertSame('blog', $captured->module);
        self::assertSame(1700000100, $captured->createdAt);
    }
}
