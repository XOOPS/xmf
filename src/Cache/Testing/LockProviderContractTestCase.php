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

use PHPUnit\Framework\TestCase;
use Xmf\Cache\LockProvider;

/**
 * Behavioral conformance contract every LockProvider must satisfy — the portable,
 * time-independent guarantees callers rely on (mutual exclusion, owner-scoped
 * release, callback lifecycle, cross-request restore, force-release). Both the
 * in-memory ArrayLockProvider and the DB-backed DatabaseLockProvider extend this
 * (the latter in an integration test with a live \XoopsDatabase); lease-expiry is
 * covered separately where a controllable clock is available.
 *
 * @tier infrastructure  @requires PHP 8.2+
 */
abstract class LockProviderContractTestCase extends TestCase
{
    /** A fresh provider whose locks share one store (a new "process"). */
    abstract protected function createProvider(): LockProvider;

    public function testFreeLockIsAcquired(): void
    {
        self::assertTrue($this->createProvider()->lock('job')->get());
    }

    public function testHeldLockBlocksAnotherOwner(): void
    {
        $provider = $this->createProvider();
        $a = $provider->lock('job', 60, 'owner-a');
        $b = $provider->lock('job', 60, 'owner-b');

        self::assertTrue($a->get(), 'first owner acquires');
        self::assertFalse($b->get(), 'second owner is excluded while held');
    }

    public function testReleaseAllowsReacquisition(): void
    {
        $provider = $this->createProvider();
        $a = $provider->lock('job', 60, 'owner-a');
        $b = $provider->lock('job', 60, 'owner-b');

        self::assertTrue($a->get());
        self::assertTrue($a->release());
        self::assertTrue($b->get(), 'freed lock can be re-acquired by another owner');
    }

    public function testReleaseByNonOwnerDoesNotFreeTheLock(): void
    {
        $provider = $this->createProvider();
        $a = $provider->lock('job', 60, 'owner-a');
        $b = $provider->lock('job', 60, 'owner-b');

        self::assertTrue($a->get());
        self::assertFalse($b->release(), 'a non-owner cannot release');
        self::assertFalse($b->get(), 'lock is still held by owner-a');
    }

    public function testCallbackRunsThenReleases(): void
    {
        $provider = $this->createProvider();
        $a = $provider->lock('job', 60, 'owner-a');
        $b = $provider->lock('job', 60, 'owner-b');

        $result = $a->get(static fn (): string => 'did-work');
        self::assertSame('did-work', $result);
        self::assertTrue($b->get(), 'lock was released after the callback');
    }

    public function testCallbackReturnsFalseWhenNotAcquired(): void
    {
        $provider = $this->createProvider();
        $a = $provider->lock('job', 60, 'owner-a');
        $b = $provider->lock('job', 60, 'owner-b');

        self::assertTrue($a->get());
        $ran = false;
        $result = $b->get(static function () use (&$ran): string {
            $ran = true;

            return 'x';
        });
        self::assertFalse($result);
        self::assertFalse($ran, 'callback must not run when the lock is not acquired');
    }

    public function testForceReleaseRemovesRegardlessOfOwner(): void
    {
        $provider = $this->createProvider();
        $a = $provider->lock('job', 60, 'owner-a');
        $b = $provider->lock('job', 60, 'owner-b');

        self::assertTrue($a->get());
        $b->forceRelease();
        self::assertTrue($b->get(), 'force-release recovers a crashed holder');
    }

    public function testRestoreLockReleasesCrossRequest(): void
    {
        $provider = $this->createProvider();
        $held = $provider->lock('job', 60, 'stable-owner');
        self::assertTrue($held->get());

        // A later "request" restores the lock by owner token and releases it.
        self::assertTrue($provider->restoreLock('job', 'stable-owner')->release());
        self::assertTrue($provider->lock('job', 60, 'owner-b')->get(), 'lock is free after cross-request release');
    }

    public function testOwnerTokenIsStable(): void
    {
        $lock = $this->createProvider()->lock('job');
        self::assertSame($lock->owner(), $lock->owner());
        self::assertNotSame('', $lock->owner());
    }
}
