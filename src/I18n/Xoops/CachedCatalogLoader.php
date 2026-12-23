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
use Xmf\I18n\Catalog\CatalogResolver;
use Xmf\I18n\Catalog\FallbackPolicy;
use Xmf\I18n\Catalog\RequestCache;
use Xmf\I18n\Loader\CatalogLoaderInterface;
use Xmf\I18n\Loader\FilesystemLoader;
use Xmf\I18n\Loader\ManifestReader;
use Xmf\I18n\LocaleContext;
use Xmf\I18n\Translation;
use Xmf\I18n\Xoops\Catalog\DbOverrideProvider;

/**
 * Loader decorator that stamps every (dirname, domain, locale) catalog with
 * its sources' mtime/size (plus a caller-supplied salt and per-module
 * version) before consulting a persistent {@see CatalogCacheInterface}. A
 * LOADER decorator rather than plain cache logic: {@see CatalogCacheInterface}
 * is a dumb key => array store, but the stamp needs
 * {@see CatalogLoaderInterface::sources()} — injecting the cache directly
 * into {@see FilesystemLoader} (as {@see \Xmf\I18n\Xoops\TranslationFactory}
 * does with {@see RequestCache}) would blind the cache to its own
 * provenance.
 *
 * A miss is NEVER persisted: an installed-later language pack must be
 * picked up on its own, not masked by a cached "no catalog" written before
 * it existed.
 *
 * STAMP GRANULARITY (K-13, documented limitation, not a defect): the stamp
 * is path + mtime + size (plus the salt/module-version inputs), NOT a
 * content digest. A source file rewritten to the exact same byte size with
 * its mtime explicitly restored to the original value will therefore be
 * treated as unchanged and the stale cached catalog will keep being served
 * until an explicit purge. Hashing every catalog source's contents
 * (hash_file()) on every request — before the cache lookup even happens —
 * would defeat the persistent cache this class exists to provide; the same
 * trade-off PHP's own opcache `validate_timestamps` setting makes. An admin
 * "clear i18n cache" control is planned for P3.
 *
 * @category  Xmf\I18n\Xoops\CachedCatalogLoader
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class CachedCatalogLoader implements CatalogLoaderInterface
{
    /** @var array<string,string> memoised stampedKey() results per "{dirname}|{domain}|{locale}" */
    private array $stampMemo = [];

    public function __construct(
        private readonly CatalogLoaderInterface $inner,
        private readonly CatalogCacheInterface $cache,
        private readonly string $salt = '',
        private readonly ?\Closure $moduleVersion = null,
    ) {
    }

    public function load(string $dirname, string $domain, string $locale): ?array
    {
        $key = $this->stampedKey($dirname, $domain, $locale);

        $cached = $this->cache->get($key);
        if (null !== $cached) {
            return $cached;
        }

        $result = $this->inner->load($dirname, $domain, $locale);
        if (null === $result) {
            return null;
        }

        $this->cache->set($key, $result);
        $this->fireCatalogLoadEvent($dirname, $domain, $locale);

        return $result;
    }

    public function has(string $dirname, string $domain, string $locale): bool
    {
        return null !== $this->load($dirname, $domain, $locale);
    }

    /** @return list<string> */
    public function sources(string $dirname, string $domain, string $locale): array
    {
        return $this->inner->sources($dirname, $domain, $locale);
    }

    /** @return bool whether the file-backed cache is usable in the current environment */
    public static function isEnabled(): bool
    {
        return defined('XOOPS_VAR_PATH') && '' !== (string) XOOPS_VAR_PATH;
    }

    /**
     * Build a fresh cache-decorated {@see Translation} instance for
     * $context, wiring its OWN {@see CatalogResolver} assembly (the plain
     * {@see TranslationFactory} is never modified). The stamp folds in the
     * core version and the manifest version of the loaded locale, so a
     * core/pack upgrade invalidates it without needing a purge.
     */
    public static function decorate(Translation $translation, LocaleContext $context, bool $debug): Translation
    {
        $coreRoot    = TranslationFactory::coreRoot();
        $modulesRoot = TranslationFactory::modulesRoot();

        $salt = defined('XOOPS_VERSION') ? (string) XOOPS_VERSION : '';

        // Stamped per loaded locale, not per page locale: pages in different languages
        // share the fallback catalogs and must not replace each other's entry.
        $manifests     = new ManifestReader($coreRoot, $modulesRoot);
        $moduleVersion = static function (string $dirname, string $locale) use ($manifests): string {
            if ('' === $dirname) {
                return self::packVersion($manifests, $locale);
            }
            try {
                $module = class_exists(\XoopsModule::class) ? \XoopsModule::getByDirname($dirname) : null; // NOSONAR the core method returns the module

                return (null !== $module) ? (string) $module->getVar('version', 'n') : '';
            } catch (\Throwable) {
                return '';
            }
        };

        $database = $GLOBALS['xoopsDB'] ?? null;
        if (!($database instanceof \XoopsMySQLDatabase)) {
            $database = null;
        }

        $resolver = new CatalogResolver(
            new self(
                new FilesystemLoader($coreRoot, $modulesRoot, new RequestCache()),
                new FileCatalogCache($context->tag),
                $salt,
                $moduleVersion
            ),
            new FallbackPolicy('en_US'),
            new DbOverrideProvider($database, $context->tag),
            new LegacyLanguageLoader(),
            $manifests
        );

        return new Translation($resolver, $context, $debug);
    }

    private static function packVersion(ManifestReader $manifests, string $locale): string
    {
        try {
            $version = $manifests->manifest('', $locale)['version'] ?? '';

            return is_string($version) ? $version : '';
        } catch (\Throwable) {
            return '';
        }
    }

    private function stampedKey(string $dirname, string $domain, string $locale): string
    {
        $memoKey = $dirname . '|' . $domain . '|' . $locale;
        if (isset($this->stampMemo[$memoKey])) {
            return $this->stampMemo[$memoKey];
        }

        $parts   = [$this->salt];
        $parts[] = (null !== $this->moduleVersion) ? ($this->moduleVersion)($dirname, $locale) : '';

        foreach ($this->inner->sources($dirname, $domain, $locale) as $path) {
            $mtime   = @filemtime($path);
            $size    = @filesize($path);
            $parts[] = $path . ':' . ($mtime ?: 0) . ':' . ($size ?: 0);
        }

        $stamp = hash('sha256', implode('|', $parts));
        $key   = $memoKey . '|' . $stamp;

        $this->stampMemo[$memoKey] = $key;

        return $key;
    }

    private function fireCatalogLoadEvent(string $dirname, string $domain, string $locale): void
    {
        if (!class_exists(\XoopsPreload::class)) {
            return;
        }

        try {
            \XoopsPreload::getInstance()->triggerEvent('core.i18n.catalog.load', [[
                'dirname' => $dirname,
                'domain'  => $domain,
                'locale'  => $locale,
                'sources' => $this->inner->sources($dirname, $domain, $locale),
            ]]);
        } catch (\Throwable) {
            // Event dispatch must never break catalog resolution.
        }
    }
}
