<?php

declare(strict_types=1);

namespace Xmf\Test\Event;

use PHPUnit\Framework\TestCase;
use Xmf\Event\ListenerProvider;

final class ListenerProviderTest extends TestCase
{
    private ListenerProvider $provider;

    protected function setUp(): void
    {
        $this->provider = new ListenerProvider();
    }

    public function testExactMatchListeners(): void
    {
        $called = false;
        $this->provider->addListener(\stdClass::class, function () use (&$called): void {
            $called = true;
        });

        $listeners = iterator_to_array($this->provider->getListenersForEvent(new \stdClass()));
        $this->assertCount(1, $listeners);

        $listeners[0]();
        $this->assertTrue($called);
    }

    public function testWildcardMatchByInstanceOf(): void
    {
        $log = [];
        $this->provider->addListener(\Countable::class, function () use (&$log): void {
            $log[] = 'wildcard';
        }, 50, true);

        $event = new \ArrayObject();
        $listeners = iterator_to_array($this->provider->getListenersForEvent($event));
        $this->assertCount(1, $listeners);
    }

    public function testPrioritySortingDescending(): void
    {
        $log = [];
        $this->provider->addListener(\stdClass::class, function () use (&$log): void {
            $log[] = 'low';
        }, 10);
        $this->provider->addListener(\stdClass::class, function () use (&$log): void {
            $log[] = 'high';
        }, 90);
        $this->provider->addListener(\stdClass::class, function () use (&$log): void {
            $log[] = 'mid';
        }, 50);

        foreach ($this->provider->getListenersForEvent(new \stdClass()) as $listener) {
            $listener();
        }

        $this->assertSame(['high', 'mid', 'low'], $log);
    }

    public function testNoListenersReturnsEmpty(): void
    {
        $listeners = iterator_to_array($this->provider->getListenersForEvent(new \stdClass()));
        $this->assertCount(0, $listeners);
    }
}
