<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Testing;

use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;

/**
 * Records all dispatched events for test assertions.
 *
 * Extends the real EventBus so registered listeners still fire.
 * Adds recording and query methods for test assertions.
 *
 * Usage:
 *   $bus = new FakeEventBus();
 *   $bus->dispatch(new ArticlePublished(42));
 *   self::assertTrue($bus->wasDispatched(ArticlePublished::class));
 *   self::assertSame(1, $bus->dispatchCount());
 */
final readonly class FakeEventBus extends EventBus
{
    /**
     * Mutable dispatch log stored in an ArrayObject to work within readonly class.
     *
     * @var \ArrayObject<int, object>
     */
    private \ArrayObject $dispatched;

    private ListenerProvider $listenerProvider;

    public function __construct(?ListenerProvider $provider = null)
    {
        $this->listenerProvider = $provider ?? new ListenerProvider();
        $this->dispatched = new \ArrayObject();
        parent::__construct($this->listenerProvider);
    }

    /**
     * Dispatch an event, recording it before delegation to parent.
     */
    public function dispatch(object $event): object
    {
        $this->dispatched[] = $event;
        return parent::dispatch($event);
    }

    /**
     * Get all dispatched events.
     *
     * @return list<object>
     */
    public function getDispatched(): array
    {
        return array_values((array) $this->dispatched);
    }

    /**
     * Get the last dispatched event, or null if none.
     */
    public function getLastDispatched(): ?object
    {
        $arr = (array) $this->dispatched;
        if ($arr === []) {
            return null;
        }

        return $arr[array_key_last($arr)];
    }

    /**
     * Check if a specific event class was dispatched.
     *
     * @param class-string $eventClass
     */
    public function wasDispatched(string $eventClass): bool
    {
        foreach ($this->dispatched as $event) {
            if ($event instanceof $eventClass) {
                return true;
            }
        }

        return false;
    }

    /**
     * Count dispatched events, optionally filtered by class.
     *
     * @param class-string|null $eventClass
     */
    public function dispatchCount(?string $eventClass = null): int
    {
        $arr = (array) $this->dispatched;
        if ($eventClass === null) {
            return count($arr);
        }

        $count = 0;
        foreach ($arr as $event) {
            if ($event instanceof $eventClass) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Get all dispatched events of a specific class.
     *
     * @template E of object
     * @param class-string<E> $eventClass
     * @return list<E>
     */
    public function getDispatchedOfType(string $eventClass): array
    {
        $result = [];
        foreach ($this->dispatched as $event) {
            if ($event instanceof $eventClass) {
                $result[] = $event;
            }
        }

        return $result;
    }

    /**
     * Clear the dispatch log.
     */
    public function reset(): void
    {
        $arr = (array) $this->dispatched;
        foreach (array_keys($arr) as $key) {
            unset($this->dispatched[$key]);
        }
    }

    /**
     * Access the underlying ListenerProvider for registering listeners.
     */
    public function getProvider(): ListenerProvider
    {
        return $this->listenerProvider;
    }
}
