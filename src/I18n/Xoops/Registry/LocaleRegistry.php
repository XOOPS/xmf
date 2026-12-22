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

namespace Xmf\I18n\Xoops\Registry;

/**
 * DB-backed registry over `i18n_locales`, the P3 replacement source for
 * {@see \Xmf\I18n\Xoops\Negotiation\EnabledLocales}'s enabled-folder set.
 *
 * BC guarantee: {@see enabledFolders()} returns `[]` — never throws, never
 * fatals — when (1) no usable database is injected, (2) information_schema
 * says the table is absent, (3) the row query itself fails, or (4) the table
 * exists but has zero enabled rows (a created-but-unseeded table must not
 * blank the site's language list; the P2 scandir fallback in EnabledLocales
 * is the safety net in every one of these cases).
 *
 * Steady state costs 0 queries per request: rows are memoised on the instance
 * AND snapshotted to a plain-array cache file, using the same atomic
 * tmp+rename+opcache_invalidate() pattern as {@see \Xmf\I18n\Xoops\FileCatalogCache::set()}.
 * The cache is purged on every write (purge-on-write), never stamp-checked.
 *
 * @category  Xmf\I18n\Xoops\Registry\LocaleRegistry
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class LocaleRegistry
{
    public const TABLE = 'i18n_locales';

    /** @var list<LocaleRow>|null in-instance memoisation; null = not yet loaded this request */
    private ?array $rows = null;

    public function __construct(
        private readonly ?\XoopsMySQLDatabase $db = null,
        private readonly ?string $cacheDir = null,
    ) {
    }

    /** True when the table is reachable and at least one row is enabled. */
    public function isAvailable(): bool
    {
        return [] !== $this->enabled();
    }

    /** @return list<LocaleRow> enabled rows, ordered by weight ASC, tag ASC */
    public function enabled(): array
    {
        return array_values(array_filter(
            $this->allRows(),
            static fn (LocaleRow $row): bool => $row->isEnabled
        ));
    }

    /** @return list<string> enabled legacy folder names, deduped, in registry order */
    public function enabledFolders(): array
    {
        $folders = [];
        foreach ($this->enabled() as $row) {
            if ('' !== $row->legacyFolder && !in_array($row->legacyFolder, $folders, true)) {
                $folders[] = $row->legacyFolder;
            }
        }

        return $folders;
    }

    /** @return list<LocaleRow> every row, including disabled ones — admin list only */
    public function all(): array
    {
        return $this->allRows();
    }

    public function byTag(string $tag): ?LocaleRow
    {
        foreach ($this->allRows() as $row) {
            if ($row->tag === $tag) {
                return $row;
            }
        }

        return null;
    }

    public function byFolder(string $folder): ?LocaleRow
    {
        foreach ($this->allRows() as $row) {
            if ($row->legacyFolder === $folder) {
                return $row;
            }
        }

        return null;
    }

    public function defaultRow(): ?LocaleRow
    {
        foreach ($this->allRows() as $row) {
            if ($row->isDefault && $row->isEnabled) {
                return $row;
            }
        }

        return null;
    }

    /** Insert or update one row (keyed by the UNIQUE `tag` column). */
    public function upsert(LocaleRow $row): bool
    {
        if (!$this->hasDb()) {
            return false;
        }

        $table = $this->db->prefix(self::TABLE);
        $sql   = 'INSERT INTO `' . $table . '`'
               . ' (tag, legacy_folder, native_name, english_name, direction, charset, fallback_tag,'
               . '  is_enabled, is_default, weight, flag_image, pack_version, coverage)'
               . ' VALUES ('
               . $this->db->quote($row->tag) . ', '
               . $this->db->quote($row->legacyFolder) . ', '
               . $this->db->quote($row->nativeName) . ', '
               . $this->db->quote($row->englishName) . ', '
               . $this->db->quote($row->direction) . ', '
               . $this->db->quote($row->charset) . ', '
               . $this->db->quote($row->fallbackTag) . ', '
               . ($row->isEnabled ? 1 : 0) . ', '
               . ($row->isDefault ? 1 : 0) . ', '
               . $row->weight . ', '
               . $this->db->quote($row->flagImage) . ', '
               . $this->db->quote($row->packVersion) . ', '
               . $row->coverage
               . ') ON DUPLICATE KEY UPDATE'
               . ' legacy_folder = VALUES(legacy_folder),'
               . ' native_name = VALUES(native_name),'
               . ' english_name = VALUES(english_name),'
               . ' direction = VALUES(direction),'
               . ' charset = VALUES(charset),'
               . ' fallback_tag = VALUES(fallback_tag),'
               . ' is_enabled = VALUES(is_enabled),'
               . ' is_default = VALUES(is_default),'
               . ' weight = VALUES(weight),'
               . ' flag_image = VALUES(flag_image),'
               . ' pack_version = VALUES(pack_version),'
               . ' coverage = VALUES(coverage)';

        if (false === $this->db->exec($sql)) {
            return false;
        }

        $this->purgeCache();

        return true;
    }

    public function setEnabled(string $tag, bool $on): bool
    {
        if (!$this->hasDb()) {
            return false;
        }

        $table = $this->db->prefix(self::TABLE);
        $sql   = 'UPDATE `' . $table . '` SET is_enabled = ' . ($on ? 1 : 0)
               . ' WHERE tag = ' . $this->db->quote($tag);

        if (false === $this->db->exec($sql)) {
            return false;
        }

        $this->purgeCache();

        return true;
    }

    /** Enforce exactly one enabled default with a single atomic UPDATE. */
    public function setDefault(string $tag): bool
    {
        if (!$this->hasDb()) {
            return false;
        }

        $candidate = $this->byTag($tag);
        if (null === $candidate || !$candidate->isEnabled) {
            return false;
        }

        $table = $this->db->prefix(self::TABLE);
        $quotedTag = $this->db->quote($tag);
        if (
            false === $this->db->exec(
                'UPDATE `' . $table . '` SET is_default = CASE WHEN tag = '
                . $quotedTag . ' THEN 1 ELSE 0 END'
            )
        ) {
            return false;
        }

        $this->purgeCache();

        return true;
    }

    public function delete(string $tag): bool
    {
        if (!$this->hasDb()) {
            return false;
        }

        $table = $this->db->prefix(self::TABLE);
        if (
            false === $this->db->exec(
                'DELETE FROM `' . $table . '` WHERE tag = ' . $this->db->quote($tag)
            )
        ) {
            return false;
        }

        $this->purgeCache();

        return true;
    }

    /** @param array<string,int> $tagToWeight */
    public function reorder(array $tagToWeight): bool
    {
        if (!$this->hasDb()) {
            return false;
        }

        $table = $this->db->prefix(self::TABLE);
        foreach ($tagToWeight as $tag => $weight) {
            $sql = 'UPDATE `' . $table . '` SET weight = ' . (int) $weight
                 . ' WHERE tag = ' . $this->db->quote((string) $tag);

            if (false === $this->db->exec($sql)) {
                $this->purgeCache(); // earlier rows may have changed already

                return false;
            }
        }

        $this->purgeCache();

        return true;
    }

    /** Drop the in-instance memoisation and the on-disk snapshot. */
    public function purgeCache(): void
    {
        $this->rows = null;

        try {
            $file = $this->cacheFile();
            if (null !== $file && is_file($file)) {
                if (function_exists('opcache_invalidate')) {
                    @opcache_invalidate($file, true);
                }
                @unlink($file);
            }
        } catch (\Throwable) {
            // Cache clearing must never break a request.
        }
    }

    private function hasDb(): bool
    {
        return $this->db instanceof \XoopsMySQLDatabase;
    }

    /** @return list<LocaleRow> */
    private function allRows(): array
    {
        if (null !== $this->rows) {
            return $this->rows;
        }

        $cached = $this->readCache();
        if (null !== $cached) {
            return $this->rows = $cached;
        }

        $rows = $this->loadFromDb();
        if (null === $rows) {
            // Not an answer of the table, so later requests must ask again.
            return $this->rows = [];
        }
        $this->rows = $rows;
        $this->writeCache($rows);

        return $rows;
    }

    /** @return list<LocaleRow>|null null = no database, no table, or a failed query */
    private function loadFromDb(): ?array
    {
        if (!$this->hasDb()) {
            return null;
        }

        $table = $this->db->prefix(self::TABLE);

        // Existence probe first: a 2.7.3 site that never ran the 2.8.0 upgrade task
        // must never surface a SQL error from a table that simply is not there yet.
        if (true !== $this->tableExists($table)) {
            return null;
        }

        $sql = 'SELECT locale_id, tag, legacy_folder, native_name, english_name, direction,'
             . ' charset, fallback_tag, is_enabled, is_default, weight, flag_image,'
             . ' pack_version, coverage'
             . ' FROM `' . $table . '`'
             . ' ORDER BY weight ASC, tag ASC';

        $result = $this->db->query($sql);
        if (!$this->db->isResultSet($result)) {
            return null;
        }

        $rows = [];
        while (is_array($row = $this->db->fetchArray($result))) {
            $rows[] = LocaleRow::fromArray($row);
        }

        return $rows;
    }

    private function tableExists(string $table): bool
    {
        $sql = 'SELECT COUNT(*) FROM information_schema.TABLES'
             . ' WHERE TABLE_SCHEMA = DATABASE()'
             . " AND TABLE_NAME = '" . $this->db->escape($table) . "'";

        $result = $this->db->query($sql);
        if (!$this->db->isResultSet($result)) {
            return false;
        }
        $row = $this->db->fetchRow($result);

        return is_array($row) && (int) $row[0] > 0;
    }

    // ── Cache: plain-array snapshot, atomic write, purge-on-write ───────────

    /** null = no private folder is known, so nothing is cached on disk */
    private function cacheBaseDir(): ?string
    {
        if (null !== $this->cacheDir) {
            return rtrim($this->cacheDir, '/\\');
        }

        // Never the shared temp folder: the cache files are PHP, and on a shared
        // server another user could place one there.
        $root = defined('XOOPS_VAR_PATH') ? rtrim((string) constant('XOOPS_VAR_PATH'), '/\\') : '';

        return '' === $root ? null : $root . '/caches/i18n';
    }

    private function cacheFile(): ?string
    {
        $dir = $this->cacheBaseDir();

        return null === $dir ? null : $dir . '/registry.php';
    }

    /** @return list<LocaleRow>|null null = no usable cache (miss, corrupt, or absent) */
    private function readCache(): ?array
    {
        try {
            $file = $this->cacheFile();
            if (null === $file || !is_file($file)) {
                return null;
            }

            $data = $this->safeInclude($file);
            if (!is_array($data)) {
                return null;
            }

            $rows = [];
            foreach ($data as $row) {
                if (!is_array($row)) {
                    return null;
                }
                $rows[] = LocaleRow::fromArray($row);
            }

            return $rows;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param list<LocaleRow> $rows */
    private function writeCache(array $rows): void
    {
        try {
            $file = $this->cacheFile();
            if (null === $file) {
                return;
            }
            $dir = dirname($file);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            if (!is_dir($dir)) {
                return;
            }

            $plain = array_map(static fn (LocaleRow $row): array => $row->toArray(), $rows);
            $body  = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($plain, true) . ";\n";

            $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
            if (false === @file_put_contents($tmp, $body, LOCK_EX)) {
                return;
            }
            @chmod($tmp, 0664); // NOSONAR cache of public texts; the web server and the CLI user may differ

            if (!@rename($tmp, $file)) {
                @unlink($tmp);

                return;
            }

            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($file, true);
            }
        } catch (\Throwable) {
            // A cache write must never break a request.
        }
    }

    /** Executes the cache file inside a variable-free static closure, discarding stray output. */
    private function safeInclude(string $file): mixed
    {
        ob_start();
        try {
            return (static function (string $__xmf_i18n_registry_cache_path__) {
                return require $__xmf_i18n_registry_cache_path__; // NOSONAR include_once would give true, not the array, on a second read
            })($file);
        } catch (\Throwable) {
            return null;
        } finally {
            ob_end_clean();
        }
    }
}
