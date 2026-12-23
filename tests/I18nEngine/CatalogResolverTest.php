<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Catalog\CatalogResolver;
use Xmf\I18n\Catalog\FallbackPolicy;
use Xmf\I18n\Catalog\LegacyLoaderInterface;
use Xmf\I18n\Catalog\NullLegacyLoader;
use Xmf\I18n\Catalog\OverrideProviderInterface;
use Xmf\I18n\Catalog\ResolutionSource;
use Xmf\I18n\Loader\CatalogLoaderInterface;
use Xmf\I18n\Loader\FilesystemLoader;
use Xmf\I18n\Loader\ManifestReader;
use Xmf\I18n\LocaleContext;

/** Records every ensureLoaded() call's arguments; never actually loads anything. */
final class CatalogResolverTestSpyLegacyLoader implements LegacyLoaderInterface
{
    /** @var list<array{0:string,1:string,2:string}> */
    public array $calls = [];

    public function ensureLoaded(string $dirname, string $legacyFile, string $legacyFolder): bool
    {
        $this->calls[] = [$dirname, $legacyFile, $legacyFolder];

        return false;
    }
}

/** Stub override provider that resolves exactly one key, and can be told to throw. */
final class CatalogResolverTestOverrideProvider implements OverrideProviderInterface
{
    public bool $throw = false;

    public function __construct(private readonly string $onlyKey, private readonly string $value)
    {
    }

    public function lookup(string $dirname, string $domain, string $key, string $locale): string|array|null
    {
        if ($this->throw) {
            throw new \RuntimeException('override boom');
        }

        return $key === $this->onlyKey ? $this->value : null;
    }

    public function isEmpty(): bool
    {
        return false;
    }
}

/** Decorates a real loader, throwing for one specific (dirname, domain, locale) triple. */
final class CatalogResolverTestThrowingLoader implements CatalogLoaderInterface
{
    public function __construct(
        private readonly CatalogLoaderInterface $inner,
        private readonly string $throwDirname,
        private readonly string $throwDomain,
        private readonly string $throwLocale,
    ) {
    }

    public function load(string $dirname, string $domain, string $locale): ?array
    {
        if ($dirname === $this->throwDirname && $domain === $this->throwDomain && $locale === $this->throwLocale) {
            throw new \RuntimeException('loader boom');
        }

        return $this->inner->load($dirname, $domain, $locale);
    }

    public function has(string $dirname, string $domain, string $locale): bool
    {
        return $this->inner->has($dirname, $domain, $locale);
    }

    public function sources(string $dirname, string $domain, string $locale): array
    {
        return $this->inner->sources($dirname, $domain, $locale);
    }
}

#[CoversClass(CatalogResolver::class)]
final class CatalogResolverTest extends TestCase
{
    private string $coreRoot;
    private string $modulesRoot;
    private FilesystemLoader $loader;
    private FallbackPolicy $policy;
    private ManifestReader $manifests;

    protected function setUp(): void
    {
        $base              = sys_get_temp_dir() . '/xmf_i18n_resolver_' . uniqid();
        $this->coreRoot    = $base . '/core';
        $this->modulesRoot = $base . '/modules';

        // Module ("testmod") catalogs — each locale carries exactly one exclusive key,
        // so a resolution's winning locale proves which fallback step actually hit.
        $this->writeCatalog($this->modulesRoot . '/testmod/locale/pt_BR/main.php', ['_TAG_KEY' => 'tag']);
        $this->writeCatalog($this->modulesRoot . '/testmod/locale/pt/main.php', ['_BASE_KEY' => 'base']);
        $this->writeCatalog($this->modulesRoot . '/testmod/locale/fr_FR/main.php', ['_PACKFALLBACK_KEY' => 'packfallback']);
        $this->writeCatalog($this->modulesRoot . '/testmod/locale/en_US/main.php', ['_FLOOR_KEY' => 'floor']);
        file_put_contents(
            $this->modulesRoot . '/testmod/locale/pt_BR/manifest.json',
            json_encode(['fallback_locale' => 'fr_FR'])
        );

        // Core catalogs.
        $this->writeCatalog($this->coreRoot . '/locale/pt_BR/main.php', ['_COREDOMAIN_KEY' => 'coredomain']);
        $this->writeCatalog($this->coreRoot . '/locale/pt_BR/global.php', ['_COREGLOBAL_KEY' => 'coreglobal']);

        if (!defined('_CATALOG_RESOLVER_TEST_LEGACY_KEY')) {
            define('_CATALOG_RESOLVER_TEST_LEGACY_KEY', 'legacy-constant-value');
        }

        $this->loader    = new FilesystemLoader($this->coreRoot, $this->modulesRoot);
        $this->policy    = new FallbackPolicy('en_US');
        $this->manifests = new ManifestReader($this->coreRoot, $this->modulesRoot);
    }

    protected function tearDown(): void
    {
        $this->rrmdir(dirname($this->coreRoot));
    }

    private function writeCatalog(string $path, array $map): void
    {
        @mkdir(dirname($path), 0777, true);
        $export = var_export($map, true);
        file_put_contents($path, "<?php\nreturn {$export};\n");
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }
            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    private function context(): LocaleContext
    {
        return LocaleContext::of('pt_BR', 'english');
    }

    #[Test]
    public function tier1OverrideWinsOverEverything(): void
    {
        $overrides = new CatalogResolverTestOverrideProvider('_OVERRIDE_KEY', 'override-value');
        $resolver  = new CatalogResolver($this->loader, $this->policy, $overrides, new NullLegacyLoader(), $this->manifests);

        $resolution = $resolver->resolve('testmod', 'main', '_OVERRIDE_KEY', $this->context());

        self::assertTrue($resolution->found());
        self::assertSame('override-value', $resolution->value);
        self::assertSame(ResolutionSource::Override, $resolution->source);
    }

    #[Test]
    public function tier2LocaleCatalogHitsOnTargetTag(): void
    {
        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', '_TAG_KEY', $this->context());

        self::assertSame(ResolutionSource::LocaleCatalog, $resolution->source);
        self::assertSame('pt_BR', $resolution->locale);
        self::assertSame('tag', $resolution->value);
    }

    #[Test]
    public function tier3FallsBackToBaseLanguage(): void
    {
        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', '_BASE_KEY', $this->context());

        self::assertSame(ResolutionSource::LocaleFallback, $resolution->source);
        self::assertSame('pt', $resolution->locale);
        self::assertSame('base', $resolution->value);
    }

    #[Test]
    public function tier4FallsBackToPackDeclaredFallback(): void
    {
        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', '_PACKFALLBACK_KEY', $this->context());

        self::assertSame(ResolutionSource::LocaleFallback, $resolution->source);
        self::assertSame('fr_FR', $resolution->locale);
        self::assertSame('packfallback', $resolution->value);
    }

    #[Test]
    public function tier5FallsBackToFloorLocale(): void
    {
        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', '_FLOOR_KEY', $this->context());

        self::assertSame(ResolutionSource::LocaleFallback, $resolution->source);
        self::assertSame('en_US', $resolution->locale);
        self::assertSame('floor', $resolution->value);
    }

    #[Test]
    public function tier67FallsBackToLegacyConstant(): void
    {
        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', '_CATALOG_RESOLVER_TEST_LEGACY_KEY', $this->context());

        self::assertSame(ResolutionSource::LegacyConstant, $resolution->source);
        self::assertSame('legacy-constant-value', $resolution->value);
    }

    #[Test]
    public function tier8FallsBackToCoreDomain(): void
    {
        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', '_COREDOMAIN_KEY', $this->context());

        self::assertSame(ResolutionSource::CoreDomain, $resolution->source);
        self::assertSame('coredomain', $resolution->value);
    }

    #[Test]
    public function tier9FallsBackToCoreGlobal(): void
    {
        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', '_COREGLOBAL_KEY', $this->context());

        self::assertSame(ResolutionSource::CoreGlobal, $resolution->source);
        self::assertSame('coreglobal', $resolution->value);
    }

    #[Test]
    public function tier11MissingWhenNothingResolves(): void
    {
        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', '_TOTALLY_MISSING_XYZ', $this->context());

        self::assertFalse($resolution->found());
        self::assertSame(ResolutionSource::Missing, $resolution->source);
        self::assertNull($resolution->value);
    }

    #[Test]
    public function fullTierOrderProofAcrossASingleResolverInstance(): void
    {
        $overrides = new CatalogResolverTestOverrideProvider('_OVERRIDE_KEY', 'override-value');
        $resolver  = new CatalogResolver($this->loader, $this->policy, $overrides, new NullLegacyLoader(), $this->manifests);
        $context   = $this->context();

        $expectations = [
            '_OVERRIDE_KEY'                        => ResolutionSource::Override,
            '_TAG_KEY'                              => ResolutionSource::LocaleCatalog,
            '_BASE_KEY'                              => ResolutionSource::LocaleFallback,
            '_PACKFALLBACK_KEY'                      => ResolutionSource::LocaleFallback,
            '_FLOOR_KEY'                             => ResolutionSource::LocaleFallback,
            '_CATALOG_RESOLVER_TEST_LEGACY_KEY'      => ResolutionSource::LegacyConstant,
            '_COREDOMAIN_KEY'                        => ResolutionSource::CoreDomain,
            '_COREGLOBAL_KEY'                        => ResolutionSource::CoreGlobal,
            '_TOTALLY_MISSING_XYZ'                   => ResolutionSource::Missing,
        ];

        foreach ($expectations as $key => $expectedSource) {
            $resolution = $resolver->resolve('testmod', 'main', $key, $context);
            self::assertSame($expectedSource, $resolution->source, "key {$key} expected source {$expectedSource->value}");
        }
    }

    #[Test]
    public function traceRecordsEveryTierExaminedUpToTheHit(): void
    {
        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', '_BASE_KEY', $this->context());

        // Consulted pt_BR (miss) then pt (hit) before returning.
        self::assertGreaterThanOrEqual(2, count($resolution->trace));
        self::assertSame('pt_BR', $resolution->trace[0]->locale);
        self::assertFalse($resolution->trace[0]->hit);
        $last = $resolution->trace[array_key_last($resolution->trace)];
        self::assertSame('pt', $last->locale);
        self::assertTrue($last->hit);
    }

    #[Test]
    public function throwingOverrideProviderDoesNotBreakResolution(): void
    {
        $overrides       = new CatalogResolverTestOverrideProvider('_OVERRIDE_KEY', 'override-value');
        $overrides->throw = true;
        $resolver        = new CatalogResolver($this->loader, $this->policy, $overrides, new NullLegacyLoader(), $this->manifests);

        $resolution = $resolver->resolve('testmod', 'main', '_TAG_KEY', $this->context());

        self::assertSame(ResolutionSource::LocaleCatalog, $resolution->source);
        self::assertSame('tag', $resolution->value);
    }

    #[Test]
    public function throwingLoaderDoesNotBreakResolutionAndFallsThrough(): void
    {
        $throwingLoader = new CatalogResolverTestThrowingLoader($this->loader, 'testmod', 'main', 'pt_BR');
        $resolver       = new CatalogResolver($throwingLoader, $this->policy, null, new NullLegacyLoader(), $this->manifests);

        // pt_BR throws for this loader; resolution must still fall through to 'pt'.
        $resolution = $resolver->resolve('testmod', 'main', '_BASE_KEY', $this->context());

        self::assertSame(ResolutionSource::LocaleFallback, $resolution->source);
        self::assertSame('pt', $resolution->locale);
        self::assertSame('base', $resolution->value);
    }

    // ── R-03: per-key English legacy fallback (tier 6 -> tier 7) ────────────

    #[Test]
    public function fallsBackToExplicitEnglishConstantWhenActiveFolderMisses(): void
    {
        // Active legacy folder is 'french', which never defines this
        // constant; only the 'english' folder does (simulated here since the
        // legacy loader is a no-op stub — the constant simply already exists
        // globally, standing in for "english/main.php already loaded it").
        if (!defined('_CATALOG_RESOLVER_TEST_ENGLISH_ONLY_KEY')) {
            define('_CATALOG_RESOLVER_TEST_ENGLISH_ONLY_KEY', 'english-only-value');
        }

        $resolver = new CatalogResolver($this->loader, $this->policy, null, new NullLegacyLoader(), $this->manifests);
        $context  = LocaleContext::of('pt_BR', 'french');

        $resolution = $resolver->resolve('testmod', 'main', '_CATALOG_RESOLVER_TEST_ENGLISH_ONLY_KEY', $context);

        self::assertTrue($resolution->found());
        self::assertSame(ResolutionSource::LegacyConstant, $resolution->source);
        self::assertSame('english-only-value', $resolution->value);
    }

    #[Test]
    public function doesNotRetryEnglishWhenActiveFolderIsAlreadyEnglish(): void
    {
        $spyLegacy = new CatalogResolverTestSpyLegacyLoader();
        $resolver  = new CatalogResolver($this->loader, $this->policy, null, $spyLegacy, $this->manifests);
        $context   = LocaleContext::of('pt_BR', 'english');

        $resolver->resolve('testmod', 'main', '_TOTALLY_MISSING_ENGLISH_ALREADY', $context);

        // legacyConstantTier runs at tier 6/7 (dirname='testmod') and again
        // at tier 10 (dirname=''); at each, only ONE ensureLoaded() call (the
        // active 'english' folder) — no redundant English retry when it is
        // already the active folder.
        self::assertSame(
            [['testmod', 'main', 'english'], ['', 'main', 'english']],
            $spyLegacy->calls
        );
    }

    #[Test]
    public function englishRetryDoesNotDoubleLoadWhenLegacyLoaderMemoizesEnglishAlready(): void
    {
        $spyLegacy = new CatalogResolverTestSpyLegacyLoader();
        $resolver  = new CatalogResolver($this->loader, $this->policy, null, $spyLegacy, $this->manifests);
        $context   = LocaleContext::of('pt_BR', 'french');

        $resolver->resolve('testmod', 'main', '_MISS_ONE', $context);

        // Each resolve() call asks the legacy loader for BOTH folders at
        // tier 6/7 (dirname='testmod') AND again at tier 10 (dirname='') —
        // the loader itself is responsible for per-key memoization (proven
        // in Binding/LegacyLanguageLoaderTest); the resolver must not skip
        // the English ensureLoaded() call just because it already tried it
        // once earlier in the SAME resolve() call.
        self::assertSame(
            [
                ['testmod', 'main', 'french'], ['testmod', 'main', 'english'],
                ['', 'main', 'french'], ['', 'main', 'english'],
            ],
            $spyLegacy->calls
        );
    }

    // ── R-04: tiers 8-9 recompute the chain against the CORE manifest ──────

    #[Test]
    public function coreDomainTierUsesCoreManifestFallbackNotTheModulesFallback(): void
    {
        // Module's OWN fallback is fr_FR (from setUp's pt_BR manifest.json);
        // the CORE has its own, DIFFERENT, declared fallback: de_DE. A core
        // catalog exists only at de_DE for this key — reachable only if the
        // resolver recomputes the chain against the core manifest at tiers
        // 8-9 instead of reusing the module's fr_FR chain.
        $this->writeCatalog($this->coreRoot . '/locale/de_DE/main.php', ['_CORE_MANIFEST_KEY' => 'core-de-de']);
        file_put_contents(
            $this->coreRoot . '/locale/pt_BR/manifest.json',
            json_encode(['fallback_locale' => 'de_DE'])
        );

        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', '_CORE_MANIFEST_KEY', $this->context());

        self::assertTrue($resolution->found());
        self::assertSame(ResolutionSource::CoreDomain, $resolution->source);
        self::assertSame('de_DE', $resolution->locale);
        self::assertSame('core-de-de', $resolution->value);
    }

    // ── R-11: the trace records a step for every tier consulted, including
    //    a throwing loader or a missing catalog, not just literal hits/misses
    //    that reached a real catalog ─────────────────────────────────────────

    #[Test]
    public function traceRecordsAStepForAThrowingLoaderTierNotJustSilentSkip(): void
    {
        $throwingLoader = new CatalogResolverTestThrowingLoader($this->loader, 'testmod', 'main', 'pt_BR');
        $resolver       = new CatalogResolver($throwingLoader, $this->policy, null, new NullLegacyLoader(), $this->manifests);

        $resolution = $resolver->resolve('testmod', 'main', '_BASE_KEY', $this->context());

        // pt_BR throws (skipped) and must still leave a trace entry before
        // falling through to 'pt' — health/P3 needs every tier consulted,
        // not only ones that returned a real catalog.
        self::assertSame('pt_BR', $resolution->trace[0]->locale);
        self::assertFalse($resolution->trace[0]->hit);
        self::assertSame('pt', $resolution->trace[1]->locale);
        self::assertTrue($resolution->trace[1]->hit);
    }

    #[Test]
    public function traceRecordsAStepWhenNoCatalogExistsForALocaleNotJustTheHit(): void
    {
        // 'testmod' has no locale/de_DE catalog at all — walkChain() must
        // still leave a miss step for it, not silently continue.
        $resolver = $this->resolverWithoutOverrides();
        $context  = LocaleContext::of('de_DE', 'german');

        $resolution = $resolver->resolve('testmod', 'main', '_FLOOR_KEY', $context);

        self::assertTrue($resolution->found());
        $locales = array_map(static fn ($step) => $step->locale, $resolution->trace);
        self::assertContains('de_DE', $locales);
    }

    // ── ACCEPTED AS DOCUMENTED BEHAVIOUR (fallback-order.md §5, Codex
    //    suspicion A): a global constant already defined resolves at the
    //    legacy-constant tier (6/7) AHEAD of the core catalog (tier 8),
    //    because PHP constants are process-global with no provenance
    //    registry. This test PINS that behaviour so a future change to it is
    //    a deliberate contract decision, not an incidental refactor. ────────

    #[Test]
    public function globalConstantCollisionResolvesAtLegacyConstantTierAheadOfCoreDomainPinned(): void
    {
        $key = '_ACCEPTED_COLLISION_GLOBAL_KEY';
        if (!defined($key)) {
            define($key, 'from-global-constant');
        }

        // A core catalog ALSO carries this exact key with a DIFFERENT value —
        // if constant provenance were somehow module-scoped, tier 8 (core
        // domain) would win instead. It does not, by design.
        $this->writeCatalog($this->coreRoot . '/locale/pt_BR/main.php', [$key => 'from-core-catalog']);

        $resolver   = $this->resolverWithoutOverrides();
        $resolution = $resolver->resolve('testmod', 'main', $key, $this->context());

        self::assertSame(ResolutionSource::LegacyConstant, $resolution->source);
        self::assertSame('from-global-constant', $resolution->value);
    }

    #[Test]
    public function clearCacheDelegatesToInjectedCache(): void
    {
        $cache = new \Xmf\I18n\Catalog\RequestCache();
        $cache->set('some-key', ['_A' => 'B']);

        $resolver = new CatalogResolver($this->loader, $this->policy, null, new NullLegacyLoader(), $this->manifests, $cache);
        $resolver->clearCache();

        self::assertFalse($cache->has('some-key'));
    }

    private function resolverWithoutOverrides(): CatalogResolver
    {
        return new CatalogResolver($this->loader, $this->policy, null, new NullLegacyLoader(), $this->manifests);
    }
}
