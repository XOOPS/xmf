<?php

declare(strict_types=1);

namespace Xmf\Test;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xmf\Language;

/**
 * Language::load() with an English fallback that cannot be used. Each test defines
 * XOOPS_ROOT_PATH, so it runs in a process of its own.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @link      https://xoops.org
 */
final class LanguageFallbackTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testAFallbackThatLinksOutOfTheFolderKeepsTheRequestedFile(): void
    {
        $base = sys_get_temp_dir() . '/xmf-language-' . bin2hex(random_bytes(6));
        $root = $base . '/root';
        $outside = $base . '/outside';
        mkdir($root . '/language/french', 0700, true);
        mkdir($outside, 0700);
        file_put_contents($root . '/language/french/fallback.php', "<?php\ndefine('XMF_TEST_FRENCH_LOADED', true);\n");
        file_put_contents($outside . '/fallback.php', "<?php\ndefine('XMF_TEST_OUTSIDE_LOADED', true);\n");
        try {
            set_error_handler(static fn (): bool => true);
            try {
                $linked = function_exists('symlink') && symlink($outside, $root . '/language/english');
            } finally {
                restore_error_handler();
            }
            if (!$linked) {
                $this->markTestSkipped('symlink() is not available');
            }
            define('XOOPS_ROOT_PATH', $root);

            $this->assertTrue(Language::load('fallback', '', 'french'));
            $this->assertTrue(defined('XMF_TEST_FRENCH_LOADED'));
            $this->assertFalse(defined('XMF_TEST_OUTSIDE_LOADED'));
        } finally {
            if (is_link($root . '/language/english')) {
                self::removeLink($root . '/language/english');
            }
            unlink($root . '/language/french/fallback.php');
            unlink($outside . '/fallback.php');
            rmdir($root . '/language/french');
            rmdir($root . '/language');
            rmdir($root);
            rmdir($outside);
            rmdir($base);
        }
    }

    #[RunInSeparateProcess]
    public function testARequestedFileThatLinksOutOfTheFolderRefusesTheRequest(): void
    {
        $base = sys_get_temp_dir() . '/xmf-language-' . bin2hex(random_bytes(6));
        $root = $base . '/root';
        $outside = $base . '/outside';
        mkdir($root . '/language/english', 0700, true);
        mkdir($outside, 0700);
        file_put_contents($root . '/language/english/fallback.php', "<?php\ndefine('XMF_TEST_ENGLISH_LOADED', true);\n");
        file_put_contents($outside . '/fallback.php', "<?php\ndefine('XMF_TEST_OUTSIDE_LOADED', true);\n");
        try {
            set_error_handler(static fn (): bool => true);
            try {
                $linked = function_exists('symlink') && symlink($outside, $root . '/language/french');
            } finally {
                restore_error_handler();
            }
            if (!$linked) {
                $this->markTestSkipped('symlink() is not available');
            }
            define('XOOPS_ROOT_PATH', $root);

            $this->assertFalse(Language::load('fallback', '', 'french'));
            $this->assertFalse(defined('XMF_TEST_ENGLISH_LOADED'), 'no fallback for a refused request');
            $this->assertFalse(defined('XMF_TEST_OUTSIDE_LOADED'));
        } finally {
            if (is_link($root . '/language/french')) {
                self::removeLink($root . '/language/french');
            }
            unlink($root . '/language/english/fallback.php');
            unlink($outside . '/fallback.php');
            rmdir($root . '/language/english');
            rmdir($root . '/language');
            rmdir($root);
            rmdir($outside);
            rmdir($base);
        }
    }

    /** Missing or invalid names return false even when the English folder exists. */
    #[RunInSeparateProcess]
    public function testInvalidNameAndValidFallback(): void
    {
        $base = sys_get_temp_dir() . '/xmf-language-' . bin2hex(random_bytes(6));
        mkdir($base . '/language/english', 0700, true);
        file_put_contents($base . '/language/english/fallback.php', '<?php return true;');
        try {
            define('XOOPS_ROOT_PATH', $base);
            foreach (['missing', "missing\n", "missing\0", "missing\t"] as $name) {
                self::assertFalse(Language::load($name));
            }
            self::assertTrue(Language::load('fallback', '', 'missing'));
        } finally {
            unlink($base . '/language/english/fallback.php');
            rmdir($base . '/language/english');
            rmdir($base . '/language');
            rmdir($base);
        }
    }

    #[RunInSeparateProcess]
    public function testADeviceNameInTheRequestedLanguageRefusesTheRequest(): void
    {
        // "missing" does not exist, so no folder is opened: the name alone refuses the request
        $base = sys_get_temp_dir() . '/xmf-language-' . bin2hex(random_bytes(6));
        mkdir($base . '/language/english', 0700, true);
        file_put_contents($base . '/language/english/fallback.php', "<?php\ndefine('XMF_TEST_ENGLISH_LOADED', true);\n");
        try {
            define('XOOPS_ROOT_PATH', $base);

            $this->assertFalse(Language::load('fallback', '', 'missing/CON'));
            $this->assertFalse(defined('XMF_TEST_ENGLISH_LOADED'), 'no fallback for a refused request');
        } finally {
            unlink($base . '/language/english/fallback.php');
            rmdir($base . '/language/english');
            rmdir($base . '/language');
            rmdir($base);
        }
    }

    /** The core is asked to load the file if it can read arrays; unsafe names never reach it. */
    #[RunInSeparateProcess]
    public function testACoreThatReadsArraysIsAskedToLoadTheFile(): void
    {
        $base = sys_get_temp_dir() . '/xmf-language-' . bin2hex(random_bytes(6));
        mkdir($base . '/class/language', 0700, true);
        $core = $base . '/class/language/LanguageCatalogs.php';
        file_put_contents($core, '<?php function xoops_loadLanguage($name, $domain = "", $language = null) {'
            . ' $GLOBALS["xmfLanguageCalls"][] = [$name, $domain, $language]; return "main" === $name; }');
        $GLOBALS['xmfLanguageCalls'] = [];
        require_once $core;
        try {
            define('XOOPS_ROOT_PATH', $base);

            self::assertTrue(Language::load('main', 'news', 'german'));
            self::assertFalse(Language::load('missing', null, 'german'));
            self::assertFalse(Language::load("main\n", 'news', 'german'));
            self::assertFalse(Language::load('main', '../news', 'german'));
            self::assertFalse(Language::load('../main', 'news', 'german'), 'the module has no language folder');
            self::assertFalse(Language::load('main', 'news', '..\\german'));
            self::assertSame([['main', 'news', 'german'], ['missing', '', 'german']], $GLOBALS['xmfLanguageCalls']);
        } finally {
            unset($GLOBALS['xmfLanguageCalls']);
            unlink($base . '/class/language/LanguageCatalogs.php');
            rmdir($base . '/class/language');
            rmdir($base . '/class');
            rmdir($base);
        }
    }

    /** The core would follow the link, so it is not asked. */
    #[RunInSeparateProcess]
    public function testTheCoreIsNotAskedIfTheFallbackLinksOutOfTheFolder(): void
    {
        $base = sys_get_temp_dir() . '/xmf-language-' . bin2hex(random_bytes(6));
        mkdir($base . '/root/class/language', 0700, true);
        mkdir($base . '/root/language/french', 0700, true);
        mkdir($base . '/outside', 0700);
        $core = $base . '/root/class/language/LanguageCatalogs.php';
        file_put_contents($core, '<?php function xoops_loadLanguage() { ++$GLOBALS["xmfLanguageCalls"]; return true; }');
        file_put_contents($base . '/root/language/french/linked.php', "<?php\ndefine('XMF_TEST_FRENCH_ONLY', true);\n");
        file_put_contents($base . '/outside/linked.php', '<?php');
        $GLOBALS['xmfLanguageCalls'] = 0;
        require_once $core;
        $link = $base . '/root/language/english';
        try {
            set_error_handler(static fn (): bool => true);
            try {
                $linked = function_exists('symlink') && symlink($base . '/outside', $link);
            } finally {
                restore_error_handler();
            }
            if (!$linked) {
                self::markTestSkipped('symlink() is not available');
            }
            define('XOOPS_ROOT_PATH', $base . '/root');

            self::assertTrue(Language::load('linked', '', 'french'));
            self::assertTrue(defined('XMF_TEST_FRENCH_ONLY'));
            self::assertSame(0, $GLOBALS['xmfLanguageCalls']);
        } finally {
            unset($GLOBALS['xmfLanguageCalls']);
            if (is_link($link)) {
                self::removeLink($link);
            }
            unlink($base . '/root/class/language/LanguageCatalogs.php');
            unlink($base . '/root/language/french/linked.php');
            unlink($base . '/outside/linked.php');
            foreach (['/root/class/language', '/root/class', '/root/language/french', '/root/language', '/root', '/outside', ''] as $folder) {
                rmdir($base . $folder);
            }
        }
    }

    /** A link to a folder is removed with rmdir() on Windows, with unlink() elsewhere. */
    private static function removeLink(string $link): void
    {
        if ('\\' === DIRECTORY_SEPARATOR) {
            rmdir($link);
        } else {
            unlink($link);
        }
    }
}
