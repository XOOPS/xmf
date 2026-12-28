<?php

declare(strict_types=1);

namespace Xmf\Test\Testing;

use PHPUnit\Framework\TestCase;
use Xmf\Event\ListenerProvider;
use Xmf\Testing\FakeEventBus;

final class FakeEventBusTest extends TestCase
{
    public function testDispatchRecordsEvent(): void
    {
        $bus = new FakeEventBus();
        $event = new \stdClass();

        $bus->dispatch($event);

        self::assertCount(1, $bus->getDispatched());
        self::assertSame($event, $bus->getDispatched()[0]);
    }

    public function testWasDispatchedChecksClass(): void
    {
        $bus = new FakeEventBus();
        $bus->dispatch(new \stdClass());

        self::assertTrue($bus->wasDispatched(\stdClass::class));
        self::assertFalse($bus->wasDispatched(\RuntimeException::class));
    }

    public function testDispatchCountReturnsTotal(): void
    {
        $bus = new FakeEventBus();
        $bus->dispatch(new \stdClass());
        $bus->dispatch(new \stdClass());
        $bus->dispatch(new \RuntimeException());

        self::assertSame(3, $bus->dispatchCount());
        self::assertSame(2, $bus->dispatchCount(\stdClass::class));
        self::assertSame(1, $bus->dispatchCount(\RuntimeException::class));
    }

    public function testResetClearsDispatchLog(): void
    {
        $bus = new FakeEventBus();
        $bus->dispatch(new \stdClass());
        $bus->dispatch(new \stdClass());

        $bus->reset();

        self::assertSame(0, $bus->dispatchCount());
        self::assertSame([], $bus->getDispatched());
    }

    public function testGetLastDispatchedReturnsLastEvent(): void
    {
        $bus = new FakeEventBus();

        self::assertNull($bus->getLastDispatched());

        $first = new \stdClass();
        $second = new \stdClass();
        $bus->dispatch($first);
        $bus->dispatch($second);

        self::assertSame($second, $bus->getLastDispatched());
    }

    public function testListenersStillFire(): void
    {
        $provider = new ListenerProvider();
        $received = [];
        $provider->addListener(\stdClass::class, function (object $event) use (&$received): void {
            $received[] = $event;
        });

        $bus = new FakeEventBus($provider);
        $event = new \stdClass();
        $bus->dispatch($event);

        self::assertCount(1, $received);
        self::assertSame($event, $received[0]);
        // Also recorded
        self::assertSame(1, $bus->dispatchCount());
    }

    public function testGetDispatchedOfTypeFilters(): void
    {
        $bus = new FakeEventBus();
        $std = new \stdClass();
        $exc = new \RuntimeException();

        $bus->dispatch($std);
        $bus->dispatch($exc);
        $bus->dispatch(new \stdClass());

        $stdEvents = $bus->getDispatchedOfType(\stdClass::class);
        self::assertCount(2, $stdEvents);
        self::assertSame($std, $stdEvents[0]);
    }

    public function testGetProviderReturnsListenerProvider(): void
    {
        $bus = new FakeEventBus();

        self::assertInstanceOf(ListenerProvider::class, $bus->getProvider());
    }
}
