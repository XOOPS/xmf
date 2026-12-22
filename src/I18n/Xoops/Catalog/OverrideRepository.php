<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

declare(strict_types=1);

namespace Xmf\I18n\Xoops\Catalog;

/**
 * Admin-facing CRUD over `i18n_overrides`, the storage side of
 * {@see DbOverrideProvider}. Read-heavy resolution stays in the provider;
 * this class is the write path used by the P3 overrides editor (spec §3.D2).
 *
 * Values are stored and returned RAW — escaping is a view concern, never a
 * storage concern (the translator contract): callers must escape on render,
 * never on save.
 *
 * Every mutator purges the on-disk override cache (purge-on-write, never
 * stamp-check) so {@see DbOverrideProvider} never serves stale data after an
 * edit — deletes ONLY `overrides.*.php` files inside the shared
 * `XOOPS_VAR_PATH/caches/i18n/` directory, leaving the locale registry
 * snapshot and the per-locale catalog cache trees untouched.
 *
 * @category  Xmf\I18n\Xoops\Catalog\OverrideRepository
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class OverrideRepository
{
    public const TABLE = 'i18n_overrides';

    public function __construct(
        private readonly ?\XoopsMySQLDatabase $db = null,
        private readonly ?string $cacheDir = null,
    ) {
    }

    /**
     * @return list<array{overrideId:int,dirname:string,domain:string,msgKey:string,locale:string,value:string,updated:int,updatedBy:int}>
     */
    public function findAll(
        ?string $locale = null,
        ?string $dirname = null,
        ?string $domain = null,
        int $limit = 50,
        int $offset = 0
    ): array {
        if (!$this->hasDb()) {
            return [];
        }

        $table = $this->db->prefix(self::TABLE);
        $where = ['1 = 1'];
        if (null !== $locale) {
            $where[] = 'locale = ' . $this->db->quote($locale);
        }
        if (null !== $dirname) {
            $where[] = 'dirname = ' . $this->db->quote($dirname);
        }
        if (null !== $domain) {
            $where[] = 'domain = ' . $this->db->quote($domain);
        }

        $sql = 'SELECT override_id, dirname, domain, msg_key, locale, value, updated, updated_by'
             . ' FROM `' . $table . '`'
             . ' WHERE ' . implode(' AND ', $where)
             . ' ORDER BY dirname ASC, domain ASC, msg_key ASC'
             . ' LIMIT ' . max(0, $limit) . ' OFFSET ' . max(0, $offset);

        $result = $this->db->query($sql);
        if (!$this->db->isResultSet($result)) {
            return [];
        }

        $rows = [];
        while (is_array($row = $this->db->fetchArray($result))) {
            $rows[] = $this->hydrate($row);
        }

        return $rows;
    }

    /** @return array{overrideId:int,dirname:string,domain:string,msgKey:string,locale:string,value:string,updated:int,updatedBy:int}|null */
    public function find(string $dirname, string $domain, string $msgKey, string $locale): ?array
    {
        if (!$this->hasDb()) {
            return null;
        }

        $table = $this->db->prefix(self::TABLE);
        $sql   = 'SELECT override_id, dirname, domain, msg_key, locale, value, updated, updated_by'
               . ' FROM `' . $table . '`'
               . ' WHERE dirname = ' . $this->db->quote($dirname)
               . ' AND domain = ' . $this->db->quote($domain)
               . ' AND msg_key = ' . $this->db->quote($msgKey)
               . ' AND locale = ' . $this->db->quote($locale);

        $result = $this->db->query($sql);
        if (!$this->db->isResultSet($result)) {
            return null;
        }

        $row = $this->db->fetchArray($result);

        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * Insert or update one override (keyed by the UNIQUE
     * dirname/domain/msg_key/locale tuple). $value is stored verbatim, RAW.
     */
    public function save(
        string $dirname,
        string $domain,
        string $msgKey,
        string $locale,
        string $value,
        int $updatedBy
    ): bool {
        if (!$this->hasDb()) {
            return false;
        }

        $table = $this->db->prefix(self::TABLE);
        $now   = time();
        $sql   = 'INSERT INTO `' . $table . '`'
               . ' (dirname, domain, msg_key, locale, value, updated, updated_by)'
               . ' VALUES ('
               . $this->db->quote($dirname) . ', '
               . $this->db->quote($domain) . ', '
               . $this->db->quote($msgKey) . ', '
               . $this->db->quote($locale) . ', '
               . $this->db->quote($value) . ', '
               . $now . ', '
               . $updatedBy
               . ') ON DUPLICATE KEY UPDATE'
               . ' value = VALUES(value),'
               . ' updated = VALUES(updated),'
               . ' updated_by = VALUES(updated_by)';

        if (false === $this->db->exec($sql)) {
            return false;
        }

        $this->purgeCache();

        return true;
    }

    public function delete(string $dirname, string $domain, string $msgKey, string $locale): bool
    {
        if (!$this->hasDb()) {
            return false;
        }

        $table = $this->db->prefix(self::TABLE);
        $sql   = 'DELETE FROM `' . $table . '`'
               . ' WHERE dirname = ' . $this->db->quote($dirname)
               . ' AND domain = ' . $this->db->quote($domain)
               . ' AND msg_key = ' . $this->db->quote($msgKey)
               . ' AND locale = ' . $this->db->quote($locale);

        if (false === $this->db->exec($sql)) {
            return false;
        }

        $this->purgeCache();

        return true;
    }

    public function deleteById(int $overrideId): bool
    {
        if (!$this->hasDb()) {
            return false;
        }

        $table = $this->db->prefix(self::TABLE);
        $sql   = 'DELETE FROM `' . $table . '` WHERE override_id = ' . $overrideId;

        if (false === $this->db->exec($sql)) {
            return false;
        }

        $this->purgeCache();

        return true;
    }

    /**
     * Purge every `overrides.*.php` file in the shared i18n cache directory.
     * Purge-on-write only — never stamp-checked. Path-guarded: only ever
     * touches files directly inside the cache base directory.
     */
    public function purgeCache(): void
    {
        try {
            $dir = $this->cacheBaseDir();
            if (null === $dir || !is_dir($dir)) {
                return;
            }

            foreach (glob($dir . '/overrides.*.php') ?: [] as $file) {
                if (!is_file($file)) {
                    continue;
                }
                if (function_exists('opcache_invalidate')) {
                    @opcache_invalidate($file, true);
                }
                @unlink($file);
            }
        } catch (\Throwable) {
            // Cache clearing must never break a request.
        }
    }

    private function cacheBaseDir(): ?string
    {
        if (null !== $this->cacheDir) {
            return rtrim($this->cacheDir, '/\\');
        }

        return DbOverrideProvider::baseDirectory();
    }

    private function hasDb(): bool
    {
        return $this->db instanceof \XoopsMySQLDatabase;
    }

    /**
     * @param array<string,mixed> $row
     * @return array{overrideId:int,dirname:string,domain:string,msgKey:string,locale:string,value:string,updated:int,updatedBy:int}
     */
    private function hydrate(array $row): array
    {
        return [
            'overrideId' => (int) ($row['override_id'] ?? 0),
            'dirname'    => (string) ($row['dirname'] ?? ''),
            'domain'     => (string) ($row['domain'] ?? ''),
            'msgKey'     => (string) ($row['msg_key'] ?? ''),
            'locale'     => (string) ($row['locale'] ?? ''),
            'value'      => (string) ($row['value'] ?? ''),
            'updated'    => (int) ($row['updated'] ?? 0),
            'updatedBy'  => (int) ($row['updated_by'] ?? 0),
        ];
    }
}
