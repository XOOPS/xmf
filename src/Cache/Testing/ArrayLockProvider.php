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
use Xmf\Cache\LockProvider;

/**
 * In-memory LockProvider for tests and single-process CLI use — the reference
 * conformance target for LockProviderContractTestCase and a drop-in for module
 * unit tests that need a real Lock without a database.
 *
 * All locks minted by one provider share one store, so mutual exclusion and
 * cross-"request" restoreLock() behave exactly like the DB provider within a
 * process. Inject a clock to drive lease expiry deterministically.
 *
 * @tier infrastructure  @requires PHP 8.2+
 */
final class ArrayLockProvider implements LockProvider
{
    /** @var \ArrayObject<string,array{owner:string,expires:int}> */
    private \ArrayObject $store;

    /** @var callable():int */
    private $clock;

    /** @param (callable():int)|null $clock defaults to time(); pass a controllable clock in tests. */
    public function __construct(?callable $clock = null)
    {
        $this->store = new \ArrayObject();
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function lock(string $name, int $seconds = 60, ?string $owner = null): Lock
    {
        return new ArrayLock($this->store, $name, $seconds, $owner ?? $this->randomOwner(), $this->clock);
    }

    public function restoreLock(string $name, string $owner): Lock
    {
        return new ArrayLock($this->store, $name, 0, $owner, $this->clock);
    }

    private function randomOwner(): string
    {
        return bin2hex(random_bytes(16));
    }
}
