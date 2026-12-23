<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Catalog\CatalogResolver;
use Xmf\I18n\Catalog\FallbackPolicy;
use Xmf\I18n\Catalog\OverrideProviderInterface;
use Xmf\I18n\Catalog\ScopedOverrideProviderInterface;
use Xmf\I18n\Loader\CatalogLoaderInterface;
use Xmf\I18n\Locale\LegacyCodes;
use Xmf\I18n\Locale\LocaleTag;
use Xmf\I18n\Locale\PluralRules;
use Xmf\I18n\LocaleContext;
use Xmf\I18n\Parser\ArrayCatalogParser;
use Xmf\I18n\Parser\CatalogShape;
use Xmf\I18n\Parser\ParseException;
use Xmf\I18n\Parser\PhpLiteral;
use Xmf\I18n\Translation;
use Xmf\I18n\Writer\JsonManifestWriter;

#[CoversNothing]
final class ReviewFixesTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function rejectedCatalogs(): array
    {
        return [
            'code before the return'  => ["<?php evil(); return ['_A' => 'x'];"],
            'return inside a function' => ["<?php function f() { return ['_A' => 'x']; }"],
            'expression after array'  => ["<?php return ['_A' => 'x'] + evil();"],
            'code after the semicolon' => ["<?php return ['_A' => 'x']; evil();"],
            'text after a closing tag' => ["<?php return ['_A' => 'x']; ?>text"],
            'missing bracket'         => ["<?php return ['_A' => 'x'"],
            'missing comma'           => ["<?php return ['_A' => 'x' '_B' => 'y'];"],
            'array without brackets'  => ['<?php return array'],
            'declare with a block'    => ["<?php declare(ticks=1); return ['_A' => 'x'];"],
        ];
    }

    #[Test]
    #[DataProvider('rejectedCatalogs')]
    public function catalogsWithAnythingButOneLiteralArrayAreRejected(string $code): void
    {
        $this->expectException(ParseException::class);
        (new ArrayCatalogParser())->parseCode($code);
    }

    #[Test]
    public function plainCatalogsAreAccepted(): void
    {
        $code = "<?php\n// note\ndeclare(strict_types=1);\n\nreturn array('_A' => 'x', '_B' => ['one' => 'a', 'other' => 'b',],);\n";

        self::assertSame(['_A' => 'x', '_B' => ['one' => 'a', 'other' => 'b']], (new ArrayCatalogParser())->parseCode($code));
    }

    #[Test]
    public function literalsAreDecodedLikePhpDoes(): void
    {
        foreach (['"caf\u{e9}"', '"a\e[0m"', '"\\\'"', '"\x41\101\$x\"\\\\"', "'it\\'s \\\\ \\n'", '"tab\t\q"'] as $literal) {
            self::assertSame(eval('return ' . $literal . ';'), PhpLiteral::decode($literal), $literal); // NOSONAR fixed literals; PHP itself is the reference
        }
    }

    #[Test]
    public function pluralMapsWithoutAValidFormAreDropped(): void
    {
        self::assertSame(['_B' => ['one' => 'x']], CatalogShape::normalize(['_A' => [1, 2], '_B' => ['one' => 'x', 'other' => 5]]));
    }

    #[Test]
    public function legacyFoldersFollowTheShippedOnes(): void
    {
        self::assertSame('brazilian', LegacyCodes::toLegacy('pt_BR'));
        self::assertSame('portuguese', LegacyCodes::toLegacy('pt_PT'));
        self::assertSame('schinese', LegacyCodes::toLegacy('zh_CN'));
        self::assertSame('tchinese', LegacyCodes::toLegacy('zh_TW'));
        self::assertSame('english', LegacyCodes::toLegacy('en_GB'));
    }

    #[Test]
    public function aLineBreakInsideATagIsRefused(): void
    {
        self::assertNull(LocaleTag::normalize("en\n_US"));
        self::assertNull(LocaleTag::normalize("en_US\n_ab"));
    }

    #[Test]
    public function czechUsesManyForFractionsOnly(): void
    {
        self::assertSame(['other', 'one', 'few', 'other'], array_map(static fn(int $n): string => PluralRules::category('cs', $n), [0, 1, 3, 5]));
        self::assertSame('many', PluralRules::category('cs', 1.5));
    }

    #[Test]
    public function manifestKeepsAZeroAndRefusesBrokenText(): void
    {
        $manifest = json_decode((new JsonManifestWriter())->render(['_A' => ['one' => '0']]), true);
        self::assertSame('0', $manifest['strings']['_A']['text']);

        $this->expectException(\JsonException::class);
        (new JsonManifestWriter())->render(['_A' => "\xE9"]);
    }

    #[Test]
    public function fallbackTextFollowsThePluralRulesOfItsOwnLanguage(): void
    {
        $loader = new class () implements CatalogLoaderInterface {
            public function load(string $dirname, string $domain, string $locale): ?array
            {
                return 'en_US' === $locale ? ['_N' => ['one' => '{count} item', 'other' => '{count} items']] : null;
            }

            public function has(string $dirname, string $domain, string $locale): bool
            {
                return null !== $this->load($dirname, $domain, $locale);
            }

            public function sources(string $dirname, string $domain, string $locale): array
            {
                return [];
            }
        };
        $overrides = new class ('en_US') implements ScopedOverrideProviderInterface {
            public function __construct(private string $locale)
            {
            }

            public function withLocale(string $locale): OverrideProviderInterface
            {
                return new self($locale);
            }

            public function lookup(string $dirname, string $domain, string $key, string $locale): ?string
            {
                return '_O' === $key && 'fr' === $this->locale && 'fr' === $locale ? 'site text' : null;
            }

            public function isEmpty(): bool
            {
                return 'fr' !== $this->locale;
            }
        };
        $translation = new Translation(new CatalogResolver($loader, new FallbackPolicy('en_US'), $overrides), LocaleContext::of('en_US'));
        $french      = $translation->withLocale('fr');

        self::assertSame('0 items', $french->transFor('news', '_N', [], 'main', 0));
        self::assertSame('site text', $french->transFor('news', '_O'));
        self::assertSame('_O', $translation->transFor('news', '_O'));
    }
}
