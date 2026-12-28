<?php

declare(strict_types=1);

namespace Xmf\Test\Event;

use PHPUnit\Framework\TestCase;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Event\StoppableEventInterface;

final class EventBusTest extends TestCase
{
    public function testImplementsPsr14Contracts(): void
    {
        $provider = new ListenerProvider();
        $bus = new EventBus($provider);

        $this->assertInstanceOf(\Psr\EventDispatcher\ListenerProviderInterface::class, $provider);
        $this->assertInstanceOf(\Psr\EventDispatcher\EventDispatcherInterface::class, $bus);
    }

    public function testDispatchCallsListeners(): void
    {
        $provider = new ListenerProvider();
        $bus = new EventBus($provider);

        $log = [];
        $provider->addListener(\stdClass::class, function (\stdClass $e) use (&$log): void {
            $log[] = 'called';
        });

        $event = new \stdClass();
        $result = $bus->dispatch($event);

        $this->assertSame($event, $result);
        $this->assertSame(['called'], $log);
    }

    public function testStoppableEventStopsPropagation(): void
    {
        $provider = new ListenerProvider();
        $bus = new EventBus($provider);

        $event = new class implements StoppableEventInterface {
            public bool $stopped = false;

            public function isPropagationStopped(): bool
            {
                return $this->stopped;
            }
        };

        $log = [];
        $provider->addListener($event::class, function ($e) use (&$log): void {
            $log[] = 'first';
            $e->stopped = true;
        }, 100);
        $provider->addListener($event::class, function ($e) use (&$log): void {
            $log[] = 'second';
        }, 10);

        $bus->dispatch($event);
        $this->assertSame(['first'], $log);
    }

    public function testDispatchReturnsEventObject(): void
    {
        $provider = new ListenerProvider();
        $bus = new EventBus($provider);
        $event = new \stdClass();

        $this->assertSame($event, $bus->dispatch($event));
    }
}
