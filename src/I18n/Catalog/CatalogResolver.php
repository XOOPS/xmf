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

namespace Xmf\I18n\Catalog;

use Xmf\I18n\Loader\CatalogLoaderInterface;
use Xmf\I18n\Loader\ManifestReader;
use Xmf\I18n\LocaleContext;

/**
 * The 11-tier XOOPS 2.8 fallback chain, with resolution-source tracking:
 *
 *   1 override
 *   2-5 module/core locale catalogs: tag, base language, pack fallback, floor
 *   6-7 legacy constant (module-scoped legacy folder load)
 *   8 core domain (same domain, dirname='')
 *   9 core global (domain='global', dirname='')
 *   10 legacy constant (core-scoped legacy folder load)
 *   11 missing
 *
 * Every tier/locale actually consulted is recorded in the returned
 * Resolution's trace, up to and including whichever step hit. A thrown
 * loader/override never breaks resolution — the tier is skipped and the
 * next one is tried.
 *
 * @category  Xmf\I18n\Catalog\CatalogResolver
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class CatalogResolver
{
    public function __construct(
        private readonly CatalogLoaderInterface $loader,
        private readonly FallbackPolicy $policy,
        private readonly ?OverrideProviderInterface $overrides = null,
        private readonly ?LegacyLoaderInterface $legacy = null,
        private readonly ?ManifestReader $manifests = null,
        private readonly ?CatalogCacheInterface $cache = null,
    ) {
    }

    public function resolve(string $dirname, string $domain, string $key, LocaleContext $context): Resolution
    {
        $trace = [];

        // Tier 1 — override.
        if (null !== $this->overrides && !$this->overrides->isEmpty()) {
            try {
                $value = $this->overrides->lookup($dirname, $domain, $key, $context->tag);
            } catch (\Throwable) {
                $value = null;
            }
            $hit     = null !== $value;
            $trace[] = new ResolutionStep(ResolutionSource::Override, $context->tag, $hit, $domain);
            if ($hit) {
                return new Resolution($key, $value, ResolutionSource::Override, $context->tag, $trace);
            }
        }

        $packFallback = $this->fallbackLocaleFor($dirname, $context->tag);

        // Tiers 2-5 — module (or core, when dirname='') locale catalogs.
        $hit = $this->walkChain($dirname, $domain, $key, $context->tag, $packFallback, $trace);
        if (null !== $hit) {
            return $hit;
        }

        // Tiers 6-7 — legacy constant, module-scoped legacy folder load.
        $hit = $this->legacyConstantTier($dirname, $domain, $key, $context, $trace);
        if (null !== $hit) {
            return $hit;
        }

        // Tiers 8-9 recompute the chain against the CORE manifest, not the
        // module's — a module fallback (e.g. fr_FR) must never mask a core
        // manifest's own declared fallback (e.g. de_DE).
        $corePackFallback = $this->fallbackLocaleFor('', $context->tag);

        // Tier 8 — core domain (skip when already scoped to core).
        if ('' !== $dirname) {
            $hit = $this->walkChain('', $domain, $key, $context->tag, $corePackFallback, $trace, ResolutionSource::CoreDomain);
            if (null !== $hit) {
                return $hit;
            }
        }

        // Tier 9 — core global.
        $hit = $this->walkChain('', 'global', $key, $context->tag, $corePackFallback, $trace, ResolutionSource::CoreGlobal);
        if (null !== $hit) {
            return $hit;
        }

        // Tier 10 — legacy constant, core-scoped legacy folder load.
        $hit = $this->legacyConstantTier('', $domain, $key, $context, $trace);
        if (null !== $hit) {
            return $hit;
        }

        // Tier 11 — missing.
        return new Resolution($key, null, ResolutionSource::Missing, '', $trace);
    }

    /**
     * The same resolver with the site overrides of another locale.
     *
     * @param string $tag canonical locale tag
     *
     * @return self this instance when the overrides are not bound to a locale
     */
    public function withLocale(string $tag): self
    {
        if (!$this->overrides instanceof ScopedOverrideProviderInterface) {
            return $this;
        }

        return new self(
            $this->loader,
            $this->policy,
            $this->overrides->withLocale($tag),
            $this->legacy,
            $this->manifests,
            $this->cache,
        );
    }

    public function clearCache(): void
    {
        $this->cache?->clear();
    }

    private function fallbackLocaleFor(string $dirname, string $tag): ?string
    {
        if (null === $this->manifests) {
            return null;
        }
        try {
            return $this->manifests->fallbackLocale($dirname, $tag);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Walk the fallback-policy locale chain for one (dirname, domain) scope.
     * When $uniformSource is null, the first locale is tagged LocaleCatalog
     * and every subsequent one LocaleFallback (module/core-domain scope);
     * when given, every locale in the chain is tagged with that single source
     * (the core-domain and core-global repeats).
     *
     * @param list<ResolutionStep> $trace
     */
    private function walkChain(
        string $dirname,
        string $domain,
        string $key,
        string $tag,
        ?string $packFallback,
        array &$trace,
        ?ResolutionSource $uniformSource = null,
    ): ?Resolution {
        $chain = $this->policy->chain($tag, $packFallback);

        foreach ($chain as $index => $locale) {
            $source = $uniformSource ?? (0 === $index ? ResolutionSource::LocaleCatalog : ResolutionSource::LocaleFallback);

            try {
                $catalog = $this->loader->load($dirname, $domain, $locale);
            } catch (\Throwable) {
                $trace[] = new ResolutionStep($source, $locale, false, $domain);
                continue;
            }
            if (null === $catalog) {
                $trace[] = new ResolutionStep($source, $locale, false, $domain);
                continue;
            }

            $hit  = array_key_exists($key, $catalog);
            $path = '';
            try {
                $sources = $this->loader->sources($dirname, $domain, $locale);
                $path    = $sources[0] ?? '';
            } catch (\Throwable) {
                $path = '';
            }

            $trace[] = new ResolutionStep($source, $locale, $hit, $domain, $path);

            if ($hit) {
                return new Resolution($key, $catalog[$key], $source, $locale, $trace);
            }
        }

        return null;
    }

    /**
     * Tiers 6-7: the active legacy folder's constant, then — per
     * fallback-order.md's per-key hybrid rule — an explicit English retry
     * when the active folder misses and isn't already English. The English
     * ensureLoaded() call is a distinct memo key from the active folder's, so
     * this never double-loads the same file (LegacyLoaderInterface
     * implementations are required to memoize per key).
     *
     * @param list<ResolutionStep> $trace
     */
    private function legacyConstantTier(
        string $dirname,
        string $domain,
        string $key,
        LocaleContext $context,
        array &$trace,
    ): ?Resolution {
        $legacyFile = DomainMap::legacyFile($domain);

        // Tier 6 — active legacy folder.
        $value   = $this->tryLegacyConstant($dirname, $legacyFile, $context->legacyFolder, $key);
        $trace[] = new ResolutionStep(ResolutionSource::LegacyConstant, $context->tag, null !== $value, $domain);
        if (null !== $value) {
            return new Resolution($key, $value, ResolutionSource::LegacyConstant, $context->tag, $trace);
        }

        // Tier 7 — explicit English fallback, skipped when already English.
        if ('english' !== $context->legacyFolder) {
            $value   = $this->tryLegacyConstant($dirname, $legacyFile, 'english', $key);
            $trace[] = new ResolutionStep(ResolutionSource::LegacyConstant, 'english', null !== $value, $domain);
            if (null !== $value) {
                return new Resolution($key, $value, ResolutionSource::LegacyConstant, 'english', $trace);
            }
        }

        return null;
    }

    /** Ensure a legacy folder is loaded and re-query the constant tier. Never throws. */
    private function tryLegacyConstant(string $dirname, string $legacyFile, string $legacyFolder, string $key): ?string
    {
        try {
            $this->legacy?->ensureLoaded($dirname, $legacyFile, $legacyFolder);
        } catch (\Throwable) {
            // Legacy loading must never break resolution.
        }

        try {
            return ConstantTier::lookup($key);
        } catch (\Throwable) {
            return null;
        }
    }
}
