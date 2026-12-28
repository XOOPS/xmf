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

namespace Xmf\Cache;

/**
 * An atomic, named advisory lock.
 *
 * Adopted from Illuminate\Contracts\Cache\Lock. Needed by the DB-backed queue
 * reservation, cron-singleton guards, and dunning/webhook idempotency — all of
 * which must guarantee "only one worker holds this at a time" without requiring
 * Redis. Obtain instances from a LockProvider.
 *
 * @tier infrastructure  @source Laravel Illuminate\Contracts\Cache  @requires PHP 8.2+
 */
interface Lock
{
    /**
     * Attempt to acquire the lock.
     *
     * @param (callable():mixed)|null $callback If given and the lock is acquired, the callback is
     *                                          run and the lock released afterwards; its return value
     *                                          is returned. If omitted, returns true/false.
     *
     * @return mixed true/false when no callback; otherwise the callback result, or false if not acquired.
     */
    public function get(?callable $callback = null): mixed;

    /**
     * Block for up to $seconds trying to acquire the lock, then behave like get().
     *
     * @param (callable():mixed)|null $callback
     *
     * @throws \RuntimeException if the lock cannot be acquired within the timeout.
     */
    public function block(int $seconds, ?callable $callback = null): mixed;

    /**
     * Release the lock. Returns false if this owner no longer holds it.
     */
    public function release(): bool;

    /**
     * Release regardless of owner (recovery path for a crashed holder).
     */
    public function forceRelease(): void;

    /**
     * The current owner token (used to prove ownership on release).
     */
    public function owner(): string;
}
