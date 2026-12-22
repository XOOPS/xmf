<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Catalog\CatalogResolver;
use Xmf\I18n\Catalog\FallbackPolicy;
use Xmf\I18n\Catalog\NullLegacyLoader;
use Xmf\I18n\Catalog\ResolutionSource;
use Xmf\I18n\Loader\FilesystemLoader;
use Xmf\I18n\LocaleContext;
use Xmf\I18n\Translation;

#[CoversClass(Translation::class)]
final class TranslationTest extends TestCase
{
    private string $coreRoot;
    private string $modulesRoot;

    protected function setUp(): void
    {
        $base              = sys_get_temp_dir() . '/xmf_i18n_translation_' . uniqid();
        $this->coreRoot    = $base . '/core';
        $this->modulesRoot = $base . '/modules';

        $this->writeCatalog($this->modulesRoot . '/testmod/locale/en_US/main.php', [
            '_HELLO'      => 'Hello {name}',
            '_ITEMS'      => ['one' => '1 item', 'other' => '{count} items'],
            '_ITEMS_PIPE' => '{count} item|{count} items',
            '_EMPTY'      => '',
        ]);

        $this->writeCatalog($this->modulesRoot . '/testmod/locale/fr_FR/main.php', [
            '_HELLO' => 'Bonjour {name}',
        ]);
    }

    protected function tearDown(): void
    {
        Translation::reset();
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

    private function makeTranslation(string $tag = 'en_US', bool $debug = false): Translation
    {
        $loader   = new FilesystemLoader($this->coreRoot, $this->modulesRoot);
        $policy   = new FallbackPolicy('en_US');
        $resolver = new CatalogResolver($loader, $policy, null, new NullLegacyLoader());
        $context  = LocaleContext::of($tag, 'english');

        return new Translation($resolver, $context, $debug);
    }

    #[Test]
    public function preInitReturnsKeyWithoutThrowing(): void
    {
        Translation::reset();

        self::assertFalse(Translation::isInitialized());
        self::assertSame('_KEY_BEFORE_INIT', Translation::translate('testmod', '_KEY_BEFORE_INIT'));
    }

    #[Test]
    public function setInstanceResolvesTranslation(): void
    {
        Translation::setInstance($this->makeTranslation());

        self::assertTrue(Translation::isInitialized());
        self::assertSame(
            'Hello World',
            Translation::translate('testmod', '_HELLO', ['name' => 'World'])
        );
    }

    #[Test]
    public function withLocaleReturnsScopedCloneWithoutTouchingStatic(): void
    {
        $original = $this->makeTranslation('en_US');
        Translation::setInstance($original);

        $scoped = $original->withLocale('fr_FR');

        self::assertSame('en_US', $original->context()->tag);
        self::assertSame('fr_FR', $scoped->context()->tag);
        self::assertSame($original, Translation::getInstance(), 'withLocale must not mutate the static instance');

        self::assertSame(
            'Bonjour World',
            $scoped->transFor('testmod', '_HELLO', ['name' => 'World'])
        );
        self::assertSame(
            'Hello World',
            $original->transFor('testmod', '_HELLO', ['name' => 'World'])
        );
    }

    #[Test]
    public function countIsAutoInjectedIntoParams(): void
    {
        $translation = $this->makeTranslation();

        self::assertSame('5 items', $translation->transFor('testmod', '_ITEMS', [], 'main', 5));
        self::assertSame('1 item', $translation->transFor('testmod', '_ITEMS', [], 'main', 1));
    }

    #[Test]
    public function pluralAndInterpolationBothApply(): void
    {
        $translation = $this->makeTranslation();

        self::assertSame('5 items', $translation->transFor('testmod', '_ITEMS_PIPE', [], 'main', 5));
        self::assertSame('1 item', $translation->transFor('testmod', '_ITEMS_PIPE', [], 'main', 1));
    }

    #[Test]
    public function explicitCountParamIsNotOverwritten(): void
    {
        $translation = $this->makeTranslation();

        // Caller-supplied 'count' param wins over auto-injection from $count.
        self::assertSame(
            '3 items',
            $translation->transFor('testmod', '_ITEMS', ['count' => 3], 'main', 5)
        );
    }

    #[Test]
    public function emptyStringValueIsReturnedAsIs(): void
    {
        $translation = $this->makeTranslation();

        self::assertSame('', $translation->transFor('testmod', '_EMPTY'));
    }

    #[Test]
    public function totalMissReturnsRawKey(): void
    {
        $translation = $this->makeTranslation();

        self::assertSame('_TOTALLY_UNKNOWN', $translation->transFor('testmod', '_TOTALLY_UNKNOWN'));
    }

    #[Test]
    public function explainExposesResolutionTrace(): void
    {
        $translation = $this->makeTranslation();

        $resolution = $translation->explain('testmod', '_HELLO');

        self::assertTrue($resolution->found());
        self::assertSame(ResolutionSource::LocaleCatalog, $resolution->source);
        self::assertNotEmpty($resolution->trace);
    }

    #[Test]
    public function resetClearsStaticInstance(): void
    {
        Translation::setInstance($this->makeTranslation());
        self::assertTrue(Translation::isInitialized());

        Translation::reset();

        self::assertFalse(Translation::isInitialized());
        self::assertNull(Translation::getInstance());
        self::assertSame('_ANY_KEY', Translation::translate('testmod', '_ANY_KEY'));
    }

    #[Test]
    public function debugTrueTriggersDeprecationOnLegacyConstantTier(): void
    {
        if (!defined('_TRANSLATION_TEST_LEGACY_KEY')) {
            define('_TRANSLATION_TEST_LEGACY_KEY', 'legacy value');
        }

        $translation = $this->makeTranslation('en_US', true);

        $errorTriggered = false;
        set_error_handler(static function (int $errno) use (&$errorTriggered): bool {
            $errorTriggered = true;

            return true;
        }, E_USER_DEPRECATED);

        $result = $translation->transFor('testmod', '_TRANSLATION_TEST_LEGACY_KEY');

        restore_error_handler();

        self::assertSame('legacy value', $result);
        self::assertTrue($errorTriggered);
    }

    // ── R-08: an error handler that CONVERTS the deprecation notice into a
    //    thrown exception must never corrupt the resolved return value ─────

    #[Test]
    public function throwingErrorHandlerOnTheDeprecationNoticeDoesNotAlterTheResolvedValue(): void
    {
        if (!defined('_TRANSLATION_TEST_THROWING_HANDLER_KEY')) {
            define('_TRANSLATION_TEST_THROWING_HANDLER_KEY', 'legacy value under throwing handler');
        }

        $translation = $this->makeTranslation('en_US', true);

        set_error_handler(static function (int $errno, string $errstr): bool {
            if (\E_USER_DEPRECATED === $errno) {
                throw new \ErrorException($errstr, 0, $errno);
            }

            return false;
        }, E_USER_DEPRECATED);

        try {
            $result = $translation->transFor('testmod', '_TRANSLATION_TEST_THROWING_HANDLER_KEY');
        } finally {
            restore_error_handler();
        }

        // The trigger_error() call is wrapped in its own try/catch; the
        // resolved value — computed and held BEFORE the notice fires — must
        // come back unaltered even though the installed handler throws.
        self::assertSame('legacy value under throwing handler', $result);
    }
}
