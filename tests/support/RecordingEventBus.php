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

/**
 * Standalone event recorder that does NOT invoke listeners.
 *
 * Unlike FakeEventBus (which extends EventBus and fires real listeners),
 * this class purely records dispatched events without side effects.
 * Useful when you want to verify events are dispatched without
 * triggering any listener logic.
 *
 * Usage:
 *   $recorder = new RecordingEventBus();
 *   $recorder->dispatch(new ArticlePublished(42));
 *   self::assertTrue($recorder->wasDispatched(ArticlePublished::class));
 */
final class RecordingEventBus
{
    /** @var list<object> */
    private array $dispatched = [];

    /** @var array<class-string, mixed> */
    private array $returns = [];

    /**
     * Configure a return value for a specific event class.
     *
     * @param class-string $eventClass
     */
    public function willReturn(string $eventClass, mixed $result): void
    {
        $this->returns[$eventClass] = $result;
    }

    /**
     * Record the event and return the configured value (or the event itself).
     */
    public function dispatch(object $event): object
    {
        $this->dispatched[] = $event;

        $class = $event::class;
        if (isset($this->returns[$class])) {
            $result = $this->returns[$class];
            return $result instanceof \Closure ? $result($event) : $event;
        }

        return $event;
    }

    /**
     * Get all dispatched events.
     *
     * @return list<object>
     */
    public function getDispatched(): array
    {
        return $this->dispatched;
    }

    /**
     * Get the last dispatched event, or null if none.
     */
    public function getLastDispatched(): ?object
    {
        if ($this->dispatched === []) {
            return null;
        }

        return $this->dispatched[array_key_last($this->dispatched)];
    }

    /**
     * Return the total number of dispatched events.
     */
    public function dispatchCount(): int
    {
        return count($this->dispatched);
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
     * Clear the dispatch log.
     */
    public function reset(): void
    {
        $this->dispatched = [];
    }
}
