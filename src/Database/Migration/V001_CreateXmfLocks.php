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

namespace Xmf\Database\Migration;

use Xmf\Database\Migration;

/**
 * Creates the `xmf_locks` table backing Xmf\Cache\DatabaseLockProvider.
 *
 * A single row per named lock: the PRIMARY KEY on `name` is what makes
 * acquisition atomic (only one concurrent INSERT can win). `expires_at` is a
 * unix timestamp; an expired row is reaped on the next acquire attempt.
 */
final class V001_CreateXmfLocks extends Migration
{
    public function version(): string
    {
        return 'cache-001-create-xmf-locks';
    }

    public function up(\XoopsDatabase $db): void
    {
        $table = $db->prefix('xmf_locks');
        $db->exec("CREATE TABLE IF NOT EXISTS `{$table}` (
            `name` VARCHAR(191) NOT NULL,
            `owner` VARCHAR(64) NOT NULL,
            `expires_at` INT(11) NOT NULL,
            PRIMARY KEY (`name`),
            KEY `idx_xmf_locks_expiry` (`expires_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(\XoopsDatabase $db): void
    {
        $db->exec('DROP TABLE IF EXISTS `' . $db->prefix('xmf_locks') . '`');
    }
}
