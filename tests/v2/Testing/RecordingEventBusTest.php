<?php

declare(strict_types=1);

namespace Xmf\Test\Testing;

use PHPUnit\Framework\TestCase;
use Xmf\Testing\RecordingEventBus;

final class RecordingEventBusTest extends TestCase
{
    public function testDispatchRecordsEvent(): void
    {
        $bus = new RecordingEventBus();
        $event = new \stdClass();

        $returned = $bus->dispatch($event);

        self::assertSame($event, $returned);
        self::assertCount(1, $bus->getDispatched());
        self::assertSame($event, $bus->getDispatched()[0]);
    }

    public function testWasDispatchedChecksClass(): void
    {
        $bus = new RecordingEventBus();
        $bus->dispatch(new \stdClass());

        self::assertTrue($bus->wasDispatched(\stdClass::class));
        self::assertFalse($bus->wasDispatched(\RuntimeException::class));
    }

    public function testDispatchCountReturnsTotal(): void
    {
        $bus = new RecordingEventBus();
        $bus->dispatch(new \stdClass());
        $bus->dispatch(new \stdClass());

        self::assertSame(2, $bus->dispatchCount());
    }

    public function testGetLastDispatched(): void
    {
        $bus = new RecordingEventBus();

        self::assertNull($bus->getLastDispatched());

        $first = new \stdClass();
        $second = new \stdClass();
        $bus->dispatch($first);
        $bus->dispatch($second);

        self::assertSame($second, $bus->getLastDispatched());
    }

    public function testResetClearsLog(): void
    {
        $bus = new RecordingEventBus();
        $bus->dispatch(new \stdClass());

        $bus->reset();

        self::assertSame(0, $bus->dispatchCount());
        self::assertSame([], $bus->getDispatched());
        self::assertFalse($bus->wasDispatched(\stdClass::class));
    }

    public function testNoListenersAreInvoked(): void
    {
        // RecordingEventBus does NOT fire listeners — it is purely a recorder.
        // This test verifies the contract: dispatch records but has no side effects.
        $bus = new RecordingEventBus();
        $event = new \stdClass();
        $event->modified = false;

        $bus->dispatch($event);

        // The event should not have been modified by any listener
        self::assertFalse($event->modified);
        self::assertTrue($bus->wasDispatched(\stdClass::class));
    }
}
