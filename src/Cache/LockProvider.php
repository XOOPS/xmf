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
 * Mints named locks. Adopted from Illuminate\Contracts\Cache\LockProvider.
 *
 * The default XOOPS implementation is DB-backed (a small `xmf_locks` table whose
 * PRIMARY KEY on `name` makes acquisition atomic: reap-expired DELETE, then a
 * guarded INSERT arbitrated by an owner read-back) so it runs on shared hosting
 * without Redis; a cache/Redis-backed provider may implement the same interface
 * for higher throughput.
 *
 * @tier infrastructure  @source Laravel Illuminate\Contracts\Cache  @requires PHP 8.2+
 */
interface LockProvider
{
    /**
     * Get a lock instance for the given name.
     *
     * @param string      $name    Logical lock name (e.g. 'queue:reserve:default').
     * @param int         $seconds Lease duration; the lock auto-expires after this many seconds.
     * @param string|null $owner   Owner token; a random one is generated if null.
     */
    public function lock(string $name, int $seconds = 60, ?string $owner = null): Lock;

    /**
     * Restore a lock instance for an owner token obtained earlier (cross-request release).
     */
    public function restoreLock(string $name, string $owner): Lock;
}
