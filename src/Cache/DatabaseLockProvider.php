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
 * DB-backed LockProvider (default). Mints DatabaseLock instances against the
 * `xmf_locks` table (see Xmf\Database\Migration\V001_CreateXmfLocks). Runs on
 * shared hosting with no Redis. A Redis/cache provider may implement
 * LockProvider for higher throughput without changing any caller.
 *
 * @tier infrastructure  @requires PHP 8.2+
 */
final class DatabaseLockProvider implements LockProvider
{
    private readonly string $table;

    public function __construct(private readonly \XoopsDatabase $db)
    {
        $this->table = $db->prefix('xmf_locks');
    }

    public function lock(string $name, int $seconds = 60, ?string $owner = null): Lock
    {
        return new DatabaseLock(
            $this->db,
            $this->table,
            $name,
            max(1, $seconds),
            $owner ?? bin2hex(random_bytes(16)),
        );
    }

    public function restoreLock(string $name, string $owner): Lock
    {
        // seconds is irrelevant for restore (used only to release a lock acquired elsewhere).
        return new DatabaseLock($this->db, $this->table, $name, 60, $owner);
    }
}
