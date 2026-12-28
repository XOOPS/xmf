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

final class V001_CreateXmfSlugs extends Migration
{
    public function up(\XoopsDatabase $db): void
    {
        $table = $db->prefix('xmf_slugs');

        $db->exec(sprintf(
            'CREATE TABLE IF NOT EXISTS `%s` (
                `slug` VARCHAR(190) NOT NULL PRIMARY KEY,
                `module` VARCHAR(64) NOT NULL,
                `entity_type` VARCHAR(64) NOT NULL,
                `entity_id` INT UNSIGNED NOT NULL,
                `is_canonical` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` INT UNSIGNED NOT NULL
            )',
            $table,
        ));

        $this->createIndexIfMissing($db, $table, 'ix_entity', ['module', 'entity_type', 'entity_id', 'is_canonical']);
        $this->createIndexIfMissing($db, $table, 'ix_canonical_lookup', ['module', 'entity_type', 'is_canonical']);
    }

    public function down(\XoopsDatabase $db): void
    {
        $db->exec(sprintf('DROP TABLE IF EXISTS `%s`', $db->prefix('xmf_slugs')));
    }

    public function version(): string
    {
        return 'routing-001-create-xmf-slugs';
    }

    /**
     * @param list<string> $columns
     */
    private function createIndexIfMissing(\XoopsDatabase $db, string $table, string $name, array $columns): void
    {
        $indexName = $table . '_' . $name;

        if ($this->isSqlite($db)) {
            $result = $db->query(sprintf(
                "SELECT name FROM sqlite_master WHERE type = 'index' AND name = %s LIMIT 1",
                $db->quote($indexName),
            ));
            if ($result !== false && $result !== true) {
                $row = $db->fetchArray($result);
                $db->freeRecordSet($result);
                if (is_array($row)) {
                    return;
                }
            }

            $db->exec(sprintf(
                'CREATE INDEX IF NOT EXISTS `%s` ON `%s` (`%s`)',
                $indexName,
                $table,
                implode('`, `', $columns),
            ));

            return;
        }

        $result = $db->query(sprintf(
            'SHOW INDEX FROM `%s` WHERE Key_name = %s',
            $table,
            $db->quote($indexName),
        ));
        if ($result !== false && $result !== true) {
            $row = $db->fetchArray($result);
            $db->freeRecordSet($result);
            if (is_array($row)) {
                return;
            }
        }

        $db->exec(sprintf(
            'CREATE INDEX `%s` ON `%s` (`%s`)',
            $indexName,
            $table,
            implode('`, `', $columns),
        ));
    }

    private function isSqlite(\XoopsDatabase $db): bool
    {
        return method_exists($db, 'getPdo');
    }
}
