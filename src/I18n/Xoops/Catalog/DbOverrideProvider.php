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

use Xmf\I18n\Catalog\ScopedOverrideProviderInterface;
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;

/**
 * DB-backed site override provider — tier 1 of the resolution chain, P3
 * replacement for {@see \Xmf\I18n\Catalog\NullOverrideProvider}.
 *
 * LAZY by contract: no database access happens at construction — this class
 * is built on EVERY request by {@see \Xmf\I18n\Xoops\TranslationFactory}, so
 * the DB is only ever touched the first time {@see lookup()} or
 * {@see isEmpty()} is actually called.
 *
 * Exactly ONE query per locale, never per key: the whole override set for
 * the constructor's locale is pulled in a single SELECT (served by
 * `KEY idx_locale_dirname`) and memoised into a flat map keyed by
 * `dirname."\0".domain."\0".key`. There is deliberately no separate
 * information_schema existence probe — a query against a table that does
 * not exist simply fails {@see \XoopsMySQLDatabase::isResultSet()} and is
 * treated identically to "no overrides", which keeps the per-locale query
 * count at exactly one either way.
 *
 * "Overrides empty" fast path: {@see isEmpty()} is true when the table is
 * missing, the query failed, or the map is empty — a 2.7.3 site that never
 * ran the P3 upgrade task and a P3 site with zero saved overrides both skip
 * tier 1 entirely. The result of a successful query (including the empty case) is cached to
 * `XOOPS_VAR_PATH/caches/i18n/overrides.{locale}.php` using the same atomic
 * tmp+rename+opcache_invalidate() write as
 * {@see \Xmf\I18n\Xoops\FileCatalogCache::set()} — an empty cached array is
 * itself the sentinel, so the zero-override steady state costs 0 queries.
 * The cache is purged on write only (by
 * {@see \Xmf\I18n\Xoops\Catalog\OverrideRepository}), never stamp-checked.
 *
 * @category  Xmf\I18n\Xoops\Catalog\DbOverrideProvider
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class DbOverrideProvider implements ScopedOverrideProviderInterface
{
    public const TABLE = 'i18n_overrides';

    /** @var array<string,string>|null null = not yet populated this instance */
    private ?array $map = null;

    /** @var array<string,self> providers of other locales */
    private array $others = [];

    public function __construct(
        private readonly ?\XoopsMySQLDatabase $db = null,
        private readonly string $locale = '',
        private readonly ?string $cacheDir = null,
    ) {
    }

    /** {@code XOOPS_VAR_PATH}/caches/i18n, or null when no private folder is known. */
    public static function baseDirectory(): ?string
    {
        // Never the shared temp folder: the cache files are PHP, and on a shared
        // server another user could place one there.
        $root = defined('XOOPS_VAR_PATH') ? rtrim((string) constant('XOOPS_VAR_PATH'), '/\\') : '';

        return '' === $root ? null : $root . '/caches/i18n';
    }

    /**
     * @param string $locale canonical locale tag
     *
     * @return self the provider of that locale, one per locale
     */
    public function withLocale(string $locale): self
    {
        return $locale === $this->locale
            ? $this
            : $this->others[$locale] ??= new self($this->db, $locale, $this->cacheDir);
    }

    public function lookup(string $dirname, string $domain, string $key, string $locale): string|array|null
    {
        // The interface's own $locale argument is only ever honoured when it
        // matches this provider's constructor locale; a cross-locale lookup
        // always returns null without touching the DB or the cache.
        if ($locale !== $this->locale) {
            return null;
        }

        $this->populate();

        $mapKey = $dirname . "\0" . $domain . "\0" . $key;

        return $this->map[$mapKey] ?? null;
    }

    /**
     * All overrides of one language file, for code that needs them before the file is loaded.
     *
     * Like lookup(), it throws nothing: without a database or a cache there are no overrides.
     *
     * @param string $dirname module dirname, or an empty string for the core
     * @param string $domain  translation domain, which is the name of the language file
     *
     * @return array<string,string> text by key, in the locale of this provider
     */
    public function forDomain(string $dirname, string $domain): array
    {
        $this->populate();

        $prefix = $dirname . "\0" . $domain . "\0";
        $length = strlen($prefix);
        $texts  = [];
        foreach ($this->map ?? [] as $mapKey => $value) {
            if (str_starts_with($mapKey, $prefix)) {
                $texts[substr($mapKey, $length)] = $value;
            }
        }

        return $texts;
    }

    public function isEmpty(): bool
    {
        $this->populate();

        return [] === $this->map;
    }

    private function populate(): void
    {
        if (null !== $this->map) {
            return;
        }

        $cached = $this->readCache();
        if (null !== $cached) {
            $this->map = $cached;

            return;
        }

        $map = $this->loadFromDb();
        if (null === $map) {
            // Caching a failure would hide the saved overrides until the next save.
            $this->map = [];

            return;
        }
        $this->map = $map;
        $this->writeCache($map);
    }

    /** @return array<string,string>|null null = no database, or a failed query */
    private function loadFromDb(): ?array
    {
        if (!$this->hasDb() || '' === $this->locale) {
            return null;
        }

        $table = $this->db->prefix(self::TABLE);
        $sql   = 'SELECT dirname, domain, msg_key, value FROM `' . $table . '`'
               . ' WHERE locale = ' . $this->db->quote($this->locale);

        $result = $this->db->query($sql);
        if (!$this->db->isResultSet($result)) {
            return null;
        }

        $map = [];
        while (is_array($row = $this->db->fetchArray($result))) {
            $mapKey = ($row['dirname'] ?? '') . "\0" . ($row['domain'] ?? '') . "\0" . ($row['msg_key'] ?? '');
            $map[$mapKey] = (string) ($row['value'] ?? '');
        }

        return $map;
    }

    private function hasDb(): bool
    {
        return $this->db instanceof \XoopsMySQLDatabase;
    }

    // ── Cache: plain-array snapshot, atomic write, purge-on-write ───────────

    private function cacheBaseDir(): ?string
    {
        if (null !== $this->cacheDir) {
            return rtrim($this->cacheDir, '/\\');
        }

        return self::baseDirectory();
    }

    private function cacheFile(): ?string
    {
        try {
            $safeLocale = PathGuard::locale($this->locale);
        } catch (PathException) {
            return null;
        }

        $dir = $this->cacheBaseDir();

        return null === $dir ? null : $dir . '/overrides.' . $safeLocale . '.php';
    }

    /** @return array<string,string>|null null = no usable cache (miss, corrupt, or absent) */
    private function readCache(): ?array
    {
        try {
            $file = $this->cacheFile();
            if (null === $file || !is_file($file)) {
                return null;
            }

            $data = $this->safeInclude($file);

            return is_array($data) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param array<string,string> $map */
    private function writeCache(array $map): void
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

            $body = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($map, true) . ";\n";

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
            return (static function (string $__xmf_i18n_overrides_cache_path__) {
                return require $__xmf_i18n_overrides_cache_path__; // NOSONAR include_once would give true, not the array, on a second read
            })($file);
        } catch (\Throwable) {
            return null;
        } finally {
            ob_end_clean();
        }
    }
}
