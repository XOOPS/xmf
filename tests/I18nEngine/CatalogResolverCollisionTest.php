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
use Xmf\I18n\Catalog\Resolution;
use Xmf\I18n\Catalog\ResolutionSource;
use Xmf\I18n\Loader\CatalogLoaderInterface;
use Xmf\I18n\Loader\FilesystemLoader;
use Xmf\I18n\Loader\ManifestReader;
use Xmf\I18n\LocaleContext;

/**
 * A switchable override provider that can be individually toggled ON/OFF —
 * used to simulate "removing" tier 1 from an otherwise fixed fixture.
 */
final class CollisionSwitchableOverrideProvider implements OverrideProviderInterface
{
    public bool $enabled = true;

    public function __construct(private readonly string $key, private readonly string $value)
    {
    }

    public function lookup(string $dirname, string $domain, string $key, string $locale): string|array|null
    {
        return ($this->enabled && $key === $this->key) ? $this->value : null;
    }

    public function isEmpty(): bool
    {
        return !$this->enabled;
    }
}

/**
 * A loader decorator that can independently "hide" the catalog for any
 * given (dirname, domain, locale) triple — simulating "removing" one tier
 * of the fallback chain without touching the fixture files on disk.
 */
final class CollisionSuppressibleLoader implements CatalogLoaderInterface
{
    /** @var array<string,true> */
    private array $suppressed = [];

    public function __construct(private readonly CatalogLoaderInterface $inner)
    {
    }

    public function suppress(string $dirname, string $domain, string $locale): void
    {
        $this->suppressed[$dirname . '|' . $domain . '|' . $locale] = true;
    }

    public function load(string $dirname, string $domain, string $locale): ?array
    {
        if (isset($this->suppressed[$dirname . '|' . $domain . '|' . $locale])) {
            return null;
        }

        return $this->inner->load($dirname, $domain, $locale);
    }

    public function has(string $dirname, string $domain, string $locale): bool
    {
        return null !== $this->load($dirname, $domain, $locale);
    }

    public function sources(string $dirname, string $domain, string $locale): array
    {
        return $this->inner->sources($dirname, $domain, $locale);
    }
}

/**
 * TEST DEBT #1 (H-p1-review-fixes.md §"TEST DEBT"): a COLLISION fixture where
 * ONE key exists at every catalog-based tier of the fallback chain
 * simultaneously (override, tag, base language, pack fallback, floor, core
 * domain, core global), with the exact winner asserted as each higher tier is
 * switched off in turn. Unlike CatalogResolverTest's per-tier tests (which
 * use tier-EXCLUSIVE keys, so a tier reordering bug would stay green), this
 * proves the ORDER itself: a bug that swapped, say, tier 8 and tier 2 would
 * still be caught here because every tier below the currently-active one
 * carries a DIFFERENT value for the SAME key.
 *
 * The legacy-constant tier (6/7/10) is deliberately proven in a SEPARATE test
 * ({@see legacyConstantTierWinsOverCoreDomainAndGlobalWhenCatalogsAlsoCarryTheKey})
 * with its own dedicated key/constant: PHP constants are process-global and
 * irreversible once defined, so folding a `define()` into the main 8-catalog
 * cascade above would leak into every later test in this class/process.
 */
#[CoversClass(CatalogResolver::class)]
final class CatalogResolverCollisionTest extends TestCase
{
    private const KEY = '_COLLISION_KEY';

    private string $coreRoot;
    private string $modulesRoot;
    private CollisionSuppressibleLoader $loader;
    private FallbackPolicy $policy;
    private ManifestReader $manifests;
    private CollisionSwitchableOverrideProvider $overrides;

    protected function setUp(): void
    {
        $base              = sys_get_temp_dir() . '/xmf_i18n_collision_' . uniqid();
        $this->coreRoot    = $base . '/core';
        $this->modulesRoot = $base . '/modules';

        // Tier 2 — module catalog at the active tag.
        $this->writeCatalog($this->modulesRoot . '/testmod/locale/pt_BR/main.php', [self::KEY => 'tier2-tag']);
        // Tier 3 — module catalog at the base language.
        $this->writeCatalog($this->modulesRoot . '/testmod/locale/pt/main.php', [self::KEY => 'tier3-base']);
        // Tier 4 — module catalog at the pack-declared fallback.
        $this->writeCatalog($this->modulesRoot . '/testmod/locale/fr_FR/main.php', [self::KEY => 'tier4-packfallback']);
        file_put_contents(
            $this->modulesRoot . '/testmod/locale/pt_BR/manifest.json',
            json_encode(['fallback_locale' => 'fr_FR'])
        );
        // Tier 5 — module catalog at the floor (en_US).
        $this->writeCatalog($this->modulesRoot . '/testmod/locale/en_US/main.php', [self::KEY => 'tier5-floor']);

        // Tier 8 — core domain catalog (same domain, dirname='').
        $this->writeCatalog($this->coreRoot . '/locale/pt_BR/main.php', [self::KEY => 'tier8-coredomain']);
        // Tier 9 — core global catalog.
        $this->writeCatalog($this->coreRoot . '/locale/pt_BR/global.php', [self::KEY => 'tier9-coreglobal']);

        $this->loader    = new CollisionSuppressibleLoader(new FilesystemLoader($this->coreRoot, $this->modulesRoot));
        $this->policy    = new FallbackPolicy('en_US');
        $this->manifests = new ManifestReader($this->coreRoot, $this->modulesRoot);
        $this->overrides = new CollisionSwitchableOverrideProvider(self::KEY, 'tier1-override');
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

    private function resolveKey(): Resolution
    {
        // No constant named '_COLLISION_KEY' is ever defined in this class,
        // so the legacy-constant tier (6/7/10) is a clean, permanent miss for
        // every test here — the cascade runs straight through tiers 1-5,8-9,11.
        $resolver = new CatalogResolver($this->loader, $this->policy, $this->overrides, new NullLegacyLoader(), $this->manifests);

        return $resolver->resolve('testmod', 'main', self::KEY, LocaleContext::of('pt_BR', 'english'));
    }

    #[Test]
    public function everyTierPresentOverrideWinsFirst(): void
    {
        $resolution = $this->resolveKey();

        self::assertSame(ResolutionSource::Override, $resolution->source);
        self::assertSame('tier1-override', $resolution->value);
    }

    #[Test]
    public function withOverrideRemovedTagCatalogWins(): void
    {
        $this->overrides->enabled = false;

        $resolution = $this->resolveKey();

        self::assertSame(ResolutionSource::LocaleCatalog, $resolution->source);
        self::assertSame('tier2-tag', $resolution->value);
    }

    #[Test]
    public function withTagCatalogAlsoRemovedBaseLanguageCatalogWins(): void
    {
        $this->overrides->enabled = false;
        $this->loader->suppress('testmod', 'main', 'pt_BR');

        $resolution = $this->resolveKey();

        self::assertSame(ResolutionSource::LocaleFallback, $resolution->source);
        self::assertSame('pt', $resolution->locale);
        self::assertSame('tier3-base', $resolution->value);
    }

    #[Test]
    public function withBaseLanguageAlsoRemovedPackFallbackCatalogWins(): void
    {
        $this->overrides->enabled = false;
        $this->loader->suppress('testmod', 'main', 'pt_BR');
        $this->loader->suppress('testmod', 'main', 'pt');

        $resolution = $this->resolveKey();

        self::assertSame(ResolutionSource::LocaleFallback, $resolution->source);
        self::assertSame('fr_FR', $resolution->locale);
        self::assertSame('tier4-packfallback', $resolution->value);
    }

    #[Test]
    public function withPackFallbackAlsoRemovedFloorCatalogWins(): void
    {
        $this->overrides->enabled = false;
        $this->loader->suppress('testmod', 'main', 'pt_BR');
        $this->loader->suppress('testmod', 'main', 'pt');
        $this->loader->suppress('testmod', 'main', 'fr_FR');

        $resolution = $this->resolveKey();

        self::assertSame(ResolutionSource::LocaleFallback, $resolution->source);
        self::assertSame('en_US', $resolution->locale);
        self::assertSame('tier5-floor', $resolution->value);
    }

    #[Test]
    public function withFloorAlsoRemovedCoreDomainWins(): void
    {
        $this->overrides->enabled = false;
        $this->loader->suppress('testmod', 'main', 'pt_BR');
        $this->loader->suppress('testmod', 'main', 'pt');
        $this->loader->suppress('testmod', 'main', 'fr_FR');
        $this->loader->suppress('testmod', 'main', 'en_US');

        $resolution = $this->resolveKey();

        self::assertSame(ResolutionSource::CoreDomain, $resolution->source);
        self::assertSame('tier8-coredomain', $resolution->value);
    }

    #[Test]
    public function withCoreDomainAlsoRemovedCoreGlobalWins(): void
    {
        $this->overrides->enabled = false;
        $this->loader->suppress('testmod', 'main', 'pt_BR');
        $this->loader->suppress('testmod', 'main', 'pt');
        $this->loader->suppress('testmod', 'main', 'fr_FR');
        $this->loader->suppress('testmod', 'main', 'en_US');
        $this->loader->suppress('', 'main', 'pt_BR');

        $resolution = $this->resolveKey();

        self::assertSame(ResolutionSource::CoreGlobal, $resolution->source);
        self::assertSame('tier9-coreglobal', $resolution->value);
    }

    #[Test]
    public function withEveryCatalogTierRemovedResolutionIsMissing(): void
    {
        $this->overrides->enabled = false;
        $this->loader->suppress('testmod', 'main', 'pt_BR');
        $this->loader->suppress('testmod', 'main', 'pt');
        $this->loader->suppress('testmod', 'main', 'fr_FR');
        $this->loader->suppress('testmod', 'main', 'en_US');
        $this->loader->suppress('', 'main', 'pt_BR');
        $this->loader->suppress('', 'global', 'pt_BR');

        $resolution = $this->resolveKey();

        self::assertFalse($resolution->found());
        self::assertSame(ResolutionSource::Missing, $resolution->source);
    }

    // ── Legacy-constant tier (6/7/10), isolated in its own dedicated key ────

    #[Test]
    public function legacyConstantTierWinsOverCoreDomainAndGlobalWhenCatalogsAlsoCarryTheKey(): void
    {
        $key = '_COLLISION_KEY_TIER6';
        if (!defined($key)) {
            define($key, 'tier6-legacyconstant');
        }

        // $key ALSO exists in the core domain/global catalogs (the exact
        // files tiers 8-9 would consult for it), proving tier 6/7 genuinely
        // wins by ORDER — not merely because no alternative exists. It does
        // NOT exist in any module catalog, so tiers 2-5 miss cleanly for it.
        $this->writeCatalog($this->coreRoot . '/locale/pt_BR/main.php', [
            self::KEY => 'tier8-coredomain',
            $key      => 'tier8-coredomain-tier6',
        ]);
        $this->writeCatalog($this->coreRoot . '/locale/pt_BR/global.php', [
            self::KEY => 'tier9-coreglobal',
            $key      => 'tier9-coreglobal-tier6',
        ]);

        $resolver   = new CatalogResolver($this->loader, $this->policy, null, new NullLegacyLoader(), $this->manifests);
        $resolution = $resolver->resolve('testmod', 'main', $key, LocaleContext::of('pt_BR', 'english'));

        self::assertSame(ResolutionSource::LegacyConstant, $resolution->source);
        self::assertSame('tier6-legacyconstant', $resolution->value);
    }
}
