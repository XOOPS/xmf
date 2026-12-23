<?php

declare(strict_types=1);

namespace Xmf\Tests\XoopsStubs\I18n;

use PHPUnit\Framework\TestCase;
use Xmf\I18n\Xoops\Catalog\DbOverrideProvider;

/**
 * The overrides of one language file, read from the cache of the provider.
 *
 * @category  Xmf\I18n\Xoops\Catalog
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class DbOverrideProviderForDomainTest extends TestCase
{
    private string $cacheDir;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/xmf_overrides_' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($this->cacheDir));
        $rows = [
            "system\0blocks\0_MB_SYSTEM_LPASS" => 'Lost?',
            "system\0blocks\0_MB_SYSTEM_RNOW"  => 'Join us',
            "system\0blocks2\0_MB_OTHER"       => 'Other file',
            "system\0admin/users\0_AM_NAME"    => 'Member name',
            "\0global\0_USERNAME"              => 'Member name',
            "blocks\0global\0_X"               => 'Other module',
        ];
        self::assertNotFalse(file_put_contents($this->cacheDir . '/overrides.fr.php', '<?php return ' . var_export($rows, true) . ';'));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->cacheDir . '/*') ?: []);
        rmdir($this->cacheDir);
    }

    public function testReturnsOnlyTheTextsOfTheFile(): void
    {
        $provider = new DbOverrideProvider(null, 'fr', $this->cacheDir);

        self::assertSame(['_MB_SYSTEM_LPASS' => 'Lost?', '_MB_SYSTEM_RNOW' => 'Join us'], $provider->forDomain('system', 'blocks'));
        self::assertSame(['_AM_NAME' => 'Member name'], $provider->forDomain('system', 'admin/users'));
        self::assertSame(['_USERNAME' => 'Member name'], $provider->forDomain('', 'global'));
    }

    public function testAnUnknownFileHasNoTexts(): void
    {
        $provider = new DbOverrideProvider(null, 'fr', $this->cacheDir);

        self::assertSame([], $provider->forDomain('system', 'main'));
        self::assertSame([], $provider->forDomain('', 'blocks'));
    }

    public function testAnotherLocaleKeepsItsOwnTexts(): void
    {
        $provider = new DbOverrideProvider(null, 'de', $this->cacheDir);

        self::assertSame([], $provider->forDomain('system', 'blocks'));
        self::assertSame(['_USERNAME' => 'Member name'], $provider->withLocale('fr')->forDomain('', 'global'));
    }
}
