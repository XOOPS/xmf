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

namespace Xmf\I18n\Loader;

use Xmf\I18n\Catalog\CatalogCacheInterface;
use Xmf\I18n\Catalog\RequestCache;
use Xmf\I18n\Parser\CatalogShape;
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;

/**
 * Loads a catalog from disk: {@code {coreRoot}/locale/{locale}/{domain}.php}
 * for the core (dirname === ''), or
 * {@code {modulesRoot}/{dirname}/locale/{locale}/{domain}.php} for a module.
 *
 * Every path component is validated through {@see PathGuard} BEFORE any
 * filesystem call; any {@see PathException} collapses to a null/empty
 * result (never propagated). Catalogs are executable PHP by design —
 * loading `require`s the file inside a variable-free static closure; the
 * safety boundary is pack validation (99-Addendum §2.1/§3.4), not parsing.
 *
 * Results (including negative lookups) are memoized per
 * "{dirname}|{domain}|{locale}" so a catalog is read from disk at most once
 * per process.
 *
 * @category  Xmf\I18n\Loader\FilesystemLoader
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class FilesystemLoader implements CatalogLoaderInterface
{
    private readonly CatalogCacheInterface $cache;

    /**
     * Keys known to have NO catalog (a negative result), tracked separately
     * from $cache so a legitimately empty catalog (`return [];`) and an
     * absent one are never confused with one another (R-05).
     *
     * @var array<string,true>
     */
    private array $absent = [];

    /**
     * The candidate path consulted for each key, recorded at the moment a
     * catalog is (successfully or unsuccessfully) read, so {@see sources()}
     * stays consistent with a memoized {@see load()} result even after the
     * file is later deleted (R-06).
     *
     * @var array<string,string|null>
     */
    private array $sourcePaths = [];

    public function __construct(
        private readonly string $coreRoot,
        private readonly string $modulesRoot,
        ?CatalogCacheInterface $cache = null,
    ) {
        $this->cache = $cache ?? new RequestCache();
    }

    public function load(string $dirname, string $domain, string $locale): ?array
    {
        $key = $this->cacheKey($dirname, $domain, $locale);

        if (isset($this->absent[$key])) {
            return null;
        }
        if ($this->cache->has($key)) {
            return $this->cache->get($key);
        }

        $path                     = $this->candidatePath($dirname, $domain, $locale);
        $this->sourcePaths[$key]  = (null !== $path && is_file($path)) ? $path : null;

        $result = $this->readCatalog($this->sourcePaths[$key]);
        if (null === $result) {
            $this->absent[$key] = true;

            return null;
        }

        $this->cache->set($key, $result);

        return $result;
    }

    public function has(string $dirname, string $domain, string $locale): bool
    {
        return null !== $this->load($dirname, $domain, $locale);
    }

    /** @return list<string> */
    public function sources(string $dirname, string $domain, string $locale): array
    {
        $key = $this->cacheKey($dirname, $domain, $locale);

        if (array_key_exists($key, $this->sourcePaths)) {
            $path = $this->sourcePaths[$key];

            return (null !== $path) ? [$path] : [];
        }

        $path = $this->candidatePath($dirname, $domain, $locale);

        return (null !== $path && is_file($path)) ? [$path] : [];
    }

    private function cacheKey(string $dirname, string $domain, string $locale): string
    {
        return $dirname . '|' . $domain . '|' . $locale;
    }

    /** @return array<string,string|array<string,string>>|null */
    private function readCatalog(?string $path): ?array
    {
        if (null === $path || !is_file($path)) {
            return null;
        }

        // Catalogs are executable PHP by design; suppress any stray output so
        // a misbehaving catalog can never leak bytes during resolution (R-07).
        ob_start();
        try {
            $data = (static function (string $__xmf_i18n_catalog_path__) {
                return require $__xmf_i18n_catalog_path__; // NOSONAR include_once would give true, not the array, on a second read
            })($path);
        } catch (\Throwable) {
            return null;
        } finally {
            ob_end_clean();
        }

        return CatalogShape::normalize($data);
    }

    private function candidatePath(string $dirname, string $domain, string $locale): ?string
    {
        try {
            $domain = PathGuard::domain($domain);
            $locale = PathGuard::locale($locale);

            if ('' !== $dirname) {
                $dirname  = PathGuard::dirname($dirname);
                $root     = $this->modulesRoot;
                $relative = $dirname . '/locale/' . $locale . '/' . $domain . '.php';
            } else {
                $root     = $this->coreRoot;
                $relative = 'locale/' . $locale . '/' . $domain . '.php';
            }

            $path = PathGuard::resolve($root, $relative);
            PathGuard::assertExtension($path, ['php']);

            return $path;
        } catch (PathException) {
            return null;
        }
    }
}
