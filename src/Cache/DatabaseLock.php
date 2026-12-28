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
 * DB-backed atomic lock. Acquisition is a reap-expired DELETE followed by an
 * INSERT against a PRIMARY KEY on `name` — only one concurrent INSERT can win,
 * so this is atomic on any MySQL/MariaDB without transactions, SKIP LOCKED, or
 * Redis. Instances are created by DatabaseLockProvider.
 *
 * @tier infrastructure  @requires PHP 8.2+
 */
final class DatabaseLock implements Lock
{
    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly string $table,     // already prefixed
        private readonly string $name,
        private readonly int $seconds,
        private readonly string $owner,
    ) {
    }

    public function get(?callable $callback = null): mixed
    {
        $acquired = $this->acquire();
        if (null === $callback) {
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
        $deadline = microtime(true) + $seconds;
        while (!$this->acquire()) {
            if (microtime(true) >= $deadline) {
                throw new \RuntimeException("Timed out acquiring lock '{$this->name}'.");
            }
            usleep(250_000); // 250ms
        }
        if (null === $callback) {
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
        $sql = "DELETE FROM `{$this->table}` WHERE `name` = " . $this->db->quote($this->name)
             . ' AND `owner` = ' . $this->db->quote($this->owner);
        $this->db->exec($sql);

        return $this->db->getAffectedRows() > 0;
    }

    public function forceRelease(): void
    {
        $this->db->exec("DELETE FROM `{$this->table}` WHERE `name` = " . $this->db->quote($this->name));
    }

    public function owner(): string
    {
        return $this->owner;
    }

    private function acquire(): bool
    {
        $now = time();

        // 1. Reap an expired holder (benign if two reapers race).
        $this->db->exec(
            "DELETE FROM `{$this->table}` WHERE `name` = " . $this->db->quote($this->name)
            . ' AND `expires_at` <= ' . $now
        );

        // 2. Attempt to claim. The PRIMARY KEY on `name` makes exactly one INSERT win.
        //    A losing INSERT hits a duplicate-key error; tolerate it whether the driver
        //    reports it via return value (fire-and-forget exec) or by throwing — the
        //    read-back in step 3 is what actually decides ownership either way.
        try {
            $this->db->exec(sprintf(
                "INSERT INTO `%s` (`name`, `owner`, `expires_at`) VALUES (%s, %s, %d)",
                $this->table,
                $this->db->quote($this->name),
                $this->db->quote($this->owner),
                $now + $this->seconds,
            ));
        } catch (\Throwable) {
            // Duplicate key (another holder) — not an error here.
        }

        // 3. We hold it iff the stored owner is ours (the winner of any INSERT race).
        return $this->currentOwner() === $this->owner;
    }

    private function currentOwner(): ?string
    {
        $res = $this->db->query(
            "SELECT `owner` FROM `{$this->table}` WHERE `name` = " . $this->db->quote($this->name) . ' LIMIT 1'
        );
        if ($res === false) {
            return null;
        }
        $row = $this->db->fetchArray($res);
        $this->db->freeRecordSet($res);

        return null === $row ? null : (string) $row['owner'];
    }
}
