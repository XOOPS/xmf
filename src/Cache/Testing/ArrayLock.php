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

namespace Xmf\Cache\Testing;

use Xmf\Cache\Lock;

/**
 * In-memory Lock over a shared store, mirroring DatabaseLock's acquire/release
 * semantics without a database. Minted by ArrayLockProvider. Time comes from an
 * injectable clock so lease expiry is testable deterministically (no sleeping).
 *
 * @tier infrastructure  @requires PHP 8.2+
 */
final class ArrayLock implements Lock
{
    /** @var callable():int */
    private $clock;

    /**
     * @param \ArrayObject<string,array{owner:string,expires:int}> $store shared across all locks of one provider
     * @param callable():int                                       $clock
     */
    public function __construct(
        private \ArrayObject $store,
        private readonly string $name,
        private readonly int $seconds,
        private readonly string $owner,
        callable $clock,
    ) {
        $this->clock = $clock;
    }

    public function get(?callable $callback = null): mixed
    {
        $acquired = $this->acquire();
        if ($callback === null) {
            return $acquired;
        }
        if (!$acquired) {
            return false;
        }
        try {
            return $callback();
        } finally {
            $this->release();
        }
    }

    public function block(int $seconds, ?callable $callback = null): mixed
    {
        $deadline = ($this->clock)() + $seconds;
        while (!$this->acquire()) {
            if (($this->clock)() >= $deadline) {
                throw new \RuntimeException("Timed out acquiring lock '{$this->name}'.");
            }
            usleep(1000);
        }
        if ($callback === null) {
            return true;
        }
        try {
            return $callback();
        } finally {
            $this->release();
        }
    }

    public function release(): bool
    {
        $held = $this->held();
        if ($held !== null && $held['owner'] === $this->owner) {
            $this->store->offsetUnset($this->name);

            return true;
        }

        return false;
    }

    public function forceRelease(): void
    {
        if ($this->store->offsetExists($this->name)) {
            $this->store->offsetUnset($this->name);
        }
    }

    public function owner(): string
    {
        return $this->owner;
    }

    private function acquire(): bool
    {
        $now = ($this->clock)();

        // Reap an expired holder.
        $held = $this->held();
        if ($held !== null && $held['expires'] <= $now) {
            $this->store->offsetUnset($this->name);
            $held = null;
        }

        // Claim if free.
        if ($held === null) {
            $this->store->offsetSet($this->name, ['owner' => $this->owner, 'expires' => $now + $this->seconds]);
        }

        $held = $this->held();

        return $held !== null && $held['owner'] === $this->owner;
    }

    /** @return array{owner:string,expires:int}|null */
    private function held(): ?array
    {
        if (!$this->store->offsetExists($this->name)) {
            return null;
        }

        return $this->store->offsetGet($this->name);
    }
}
