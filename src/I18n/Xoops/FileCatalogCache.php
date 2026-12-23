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

namespace Xmf\I18n\Xoops;

use Xmf\I18n\Catalog\CatalogCacheInterface;
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;

/**
 * Persistent, stamped, file-backed catalog cache:
 * `XOOPS_VAR_PATH/caches/i18n/{locale}/{dirname}.{domain}.php` (dirname
 * 'core' when the scope is ''). The stamp — built by {@see CachedCatalogLoader}
 * from source mtimes/sizes plus core/module/pack versions — is stored
 * INSIDE the file, not encoded in its name, so the cache directory never
 * grows unbounded across deploys; a stamp mismatch is simply a cache miss
 * and the writer overwrites the stale file.
 *
 * P2 wires NO automatic purge triggers (I-p2-decisions Q6) — correctness is
 * carried entirely by the stamp. Admin "clear i18n cache", override-save,
 * and installer purge hooks land in P3 with the admin UI; {@see purge()} is
 * exposed today only as a manual/CLI escape hatch.
 *
 * Every failure mode (missing directory, unwritable disk, corrupt file,
 * a catalog file that echoes stray output) is swallowed — a cache read or
 * write must never break a request.
 *
 * @category  Xmf\I18n\Xoops\FileCatalogCache
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class FileCatalogCache implements CatalogCacheInterface
{
    /**
     * Every catalog is stored under its own locale, so the fallback languages of a
     * page are cached too.
     *
     * @param string $locale the locale that clear() empties
     */
    public function __construct(
        private readonly string $locale,
        private readonly ?string $baseDir = null,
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
     * @param string $key "{dirname}|{domain}|{locale}|{stamp}" as built by
     *                     {@see CachedCatalogLoader::stampedKey()}
     */
    public function get(string $key): ?array
    {
        try {
            [$dirname, $domain, $locale, $expectedStamp] = $this->parseKey($key);

            $file = $this->filePathFor($locale, $dirname, $domain);
            if (null === $file || !is_file($file)) {
                return null;
            }

            $data = $this->safeInclude($file);
            if (!is_array($data)) {
                return null;
            }
            if (($data['stamp'] ?? null) !== $expectedStamp) {
                return null;
            }
            if (!isset($data['catalog']) || !is_array($data['catalog'])) {
                return null;
            }

            return $data['catalog'];
        } catch (\Throwable) {
            return null;
        }
    }

    public function set(string $key, array $catalog): void
    {
        try {
            [$dirname, $domain, $locale, $stamp] = $this->parseKey($key);

            $file = $this->filePathFor($locale, $dirname, $domain);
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

            $body = "<?php\n\ndeclare(strict_types=1);\n\nreturn ["
                . "'stamp' => " . var_export($stamp, true) . ', '
                . "'catalog' => " . var_export($catalog, true)
                . "];\n";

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

    public function has(string $key): bool
    {
        return null !== $this->get($key);
    }

    public function clear(): void
    {
        try {
            $safeLocale = PathGuard::locale($this->locale);
            $root = $this->root();
            if (null !== $root) {
                self::removeTree($root . '/' . $safeLocale);
            }
        } catch (\Throwable) {
            // Cache clearing must never break a request.
        }
    }

    /** Manual/CLI purge — remove one locale's cache tree, or the whole cache root when null. */
    public static function purge(?string $locale = null): bool
    {
        try {
            $base = self::baseDirectory();
            if (null === $base) {
                return true; // nothing is cached without a private folder
            }
            if (null === $locale) {
                return self::removeTree($base);
            }

            if (!PathGuard::isSafeComponent($locale)) {
                return false;
            }

            return self::removeTree($base . '/' . $locale);
        } catch (\Throwable) {
            return false;
        }
    }

    private function root(): ?string
    {
        return $this->baseDir ?? self::baseDirectory();
    }

    /** @return array{0:string,1:string,2:string,3:string} */
    private function parseKey(string $key): array
    {
        $parts = explode('|', $key, 4);
        if (4 !== count($parts)) {
            throw new \RuntimeException('Malformed i18n cache key.');
        }

        return $parts;
    }

    private function filePathFor(string $locale, string $dirname, string $domain): ?string
    {
        try {
            $safeLocale     = PathGuard::locale($locale);
            $safeDomain     = PathGuard::domain($domain);
            $dirComponent   = ('' === $dirname) ? 'core' : PathGuard::dirname($dirname);

            $root           = $this->root();

            return null === $root ? null : rtrim($root, '/\\') . '/' . $safeLocale . '/' . $dirComponent . '.' . $safeDomain . '.php';
        } catch (PathException) {
            return null;
        }
    }

    /** Executes the catalog file inside a variable-free static closure, discarding any stray output. */
    private function safeInclude(string $file): mixed
    {
        ob_start();
        try {
            return (static function (string $__xmf_i18n_cache_path__) {
                return require $__xmf_i18n_cache_path__; // NOSONAR include_once would give true, not the array, on a second read
            })($file);
        } catch (\Throwable) {
            return null;
        } finally {
            ob_end_clean();
        }
    }

    /**
     * Recursive removal that never follows/descends into a symlink or
     * junction: an entry that is neither a regular file NOR a traversable
     * real directory (an NTFS junction is neither {@see is_link()} nor
     * {@see is_dir()} to PHP) is treated as a single LEAF and removed
     * directly, never recursed into. Returns whether $dir is actually gone
     * afterwards — callers must never report success without checking.
     */
    private static function removeTree(string $dir): bool
    {
        if (!self::isTraversableRealDirectory($dir)) {
            // Already gone, a plain file, or a junction/reparse point
            // standing in for the whole tree — a leaf, never descended into.
            return self::removeLeaf($dir);
        }

        $items = @scandir($dir);
        if (false === $items) {
            return !file_exists($dir);
        }

        $ok = true;
        foreach ($items as $item) {
            if ('.' === $item || '..' === $item) {
                continue;
            }

            $path = $dir . '/' . $item;

            if (is_file($path)) {
                if (function_exists('opcache_invalidate')) {
                    @opcache_invalidate($path, true);
                }
                $ok = (@unlink($path) || !file_exists($path)) && $ok;
                continue;
            }

            if (self::isTraversableRealDirectory($path)) {
                $ok = self::removeTree($path) && $ok;
                continue;
            }

            // Not a regular file and not a traversable real directory
            // (e.g. a junction) — a leaf: remove it directly, never descend.
            $ok = self::removeLeaf($path) && $ok;
        }

        @rmdir($dir);

        return $ok && !is_dir($dir);
    }

    /** True only for an entry PHP can both recognise as a directory and safely recurse into. */
    private static function isTraversableRealDirectory(string $path): bool
    {
        return !is_link($path) && is_dir($path);
    }

    /**
     * Remove a single non-traversable entry. We cannot trust is_dir()/
     * is_link() to reliably distinguish a regular file from a directory-like
     * reparse point (a junction reports as neither to PHP), so try rmdir()
     * first (what a junction/directory needs) then unlink() (what a regular
     * file/symlink needs) — the wrong one is a harmless no-op failure.
     */
    private static function removeLeaf(string $path): bool
    {
        if (!file_exists($path) && !is_link($path)) {
            return true; // already gone
        }

        if (is_file($path) && function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);
        }

        if (@rmdir($path)) {
            return true;
        }
        if (@unlink($path)) {
            return true;
        }

        return !file_exists($path) && !is_link($path);
    }
}
