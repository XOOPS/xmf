<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\IPAddress;
use Xmf\Metagen;
use Xmf\Request;

/**
 * Unit tests for the Request header, IPAddress subnet, GenericHelper and Translator
 * additions and for pinned Metagen::assignTitle() behavior. Covers happy path, edge cases, and
 * failure/hostile inputs for every new or changed public API.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class XmfAdditionsTest extends TestCase
{
    /** Only module information constants participate in reverse translation. */
    #[Test]
    public function reverseLookupUsesOnlyTheModuleInfoPrefix(): void
    {
        define('_CONFORMANCE_MI_OTHER', 'Alternate label');
        define('_MI_CONFORMANCE_TITLE', 'Canonical label');
        self::assertSame('Alternate label', \Xmf\I18n\Translator::keyFor('Alternate label', 'conformance'));
        self::assertSame('_MI_CONFORMANCE_TITLE', \Xmf\I18n\Translator::keyFor('Canonical label', 'conformance'));
    }

    /** @var array<string, mixed> */
    private array $origServer = [];

    /** The globals the tests replace */
    private const GLOBALS_SET = ['xoopsTpl', 'xoopsOption'];

    /** @var array<string, mixed> those of GLOBALS_SET that were set, as they were */
    private array $origGlobals = [];

    protected function setUp(): void
    {
        $this->origServer = $_SERVER;
        Request::resetHeaders();
        foreach (self::GLOBALS_SET as $name) {
            if (array_key_exists($name, $GLOBALS)) {
                $this->origGlobals[$name] = $GLOBALS[$name];
            }
        }
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->origServer;
        Request::resetHeaders();
        foreach (self::GLOBALS_SET as $name) {
            if (array_key_exists($name, $this->origGlobals)) {
                $GLOBALS[$name] = $this->origGlobals[$name];
            } else {
                unset($GLOBALS[$name]);
            }
        }
    }

    // -------------------------------------------------------------------------
    // Request::getHeader() & Request::resetHeaders()
    // -------------------------------------------------------------------------

    #[Test]
    public function requestGetHeaderHappyPathReadsHttpAndContentHeaders(): void
    {
        $_SERVER['HTTP_X_CUSTOM_TEST'] = 'alpha';
        $_SERVER['HTTP_IF_NONE_MATCH'] = 'W/"abc-123"';
        $_SERVER['CONTENT_TYPE']       = 'application/json; charset=utf-8';
        $_SERVER['CONTENT_LENGTH']     = '512';

        self::assertSame('alpha', Request::getHeader('X-Custom-Test'));
        self::assertSame('application/json; charset=utf-8', Request::getHeader('Content-Type'));
        self::assertSame('512', Request::getHeader('Content-Length'));
        self::assertSame('W/"abc-123"', Request::getHeader('If-None-Match', ''));
    }

    #[Test]
    public function requestGetHeaderEdgeCasesCoverMissingDefaultCaseInsensitivityAndResetHeaders(): void
    {
        $_SERVER['HTTP_X_CUSTOM_TEST'] = 'alpha';
        $_SERVER['HTTP_X_EMPTY']       = '';

        self::assertSame('fallback', Request::getHeader('X-Does-Not-Exist', 'fallback'));
        self::assertSame('alpha', Request::getHeader('x-custom-test'));
        self::assertSame('', Request::getHeader('X-Empty', 'fallback'));

        // Cached value persists across $_SERVER mutations until resetHeaders() is called
        $_SERVER['HTTP_X_CUSTOM_TEST'] = 'beta';
        self::assertSame('alpha', Request::getHeader('X-Custom-Test'));

        Request::resetHeaders();
        self::assertSame('beta', Request::getHeader('X-Custom-Test'));
    }

    #[Test]
    public function requestGetHeaderFailureAndHostileInputRejectsNonStringAndFiltersUnsafeTags(): void
    {
        $_SERVER['HTTP_X_BAD'] = ['nested'];
        $_SERVER['HTTP_X_XSS'] = '<script>alert(1)</script>ok';
        Request::resetHeaders();

        self::assertSame('safe-default', Request::getHeader('X-Bad', 'safe-default'));
        self::assertStringNotContainsString('<script>', Request::getHeader('X-Xss', ''));
    }

    // -------------------------------------------------------------------------
    // Metagen::assignTitle() pinned 1.3.x behavior
    // -------------------------------------------------------------------------

    #[Test]
    public function metagenAssignTitleKeepsTheCurrentPunctuationStripping(): void
    {
        // Deferred to XMF 2.0: pin current 1.3.x behavior where assignTitle() runs purifyText(),
        // stripping tags/newlines as well as punctuation such as ':', '(', ')' from titles.
        $assigned = [];
        $GLOBALS['xoopsTpl'] = new class($assigned) {
            /** @var array<string, mixed> */
            public array $assigned;

            /** @param array<string, mixed> $assigned */
            public function __construct(array &$assigned)
            {
                $this->assigned = &$assigned;
            }

            public function assign(string $key, mixed $value = null): void
            {
                $this->assigned[$key] = $value;
            }
        };

        Metagen::assignTitle("Search Results: <b>café</b> (page 1)\nextra");
        self::assertArrayHasKey('xoops_pagetitle', $assigned);
        self::assertSame('Search Results café page 1 extra', $assigned['xoops_pagetitle']);
    }

    #[Test]
    public function metagenAssignTitleEdgeCasesLeaveXoopsOptionUntouchedWithoutTemplateGlobal(): void
    {
        unset($GLOBALS['xoopsTpl']);
        $GLOBALS['xoopsOption'] = ['existing' => 'keep'];

        Metagen::assignTitle('Schedule: Spring (2026)!');
        self::assertSame(['existing' => 'keep'], $GLOBALS['xoopsOption']);

        Metagen::assignTitle('');
        self::assertSame(['existing' => 'keep'], $GLOBALS['xoopsOption']);
    }

    // -------------------------------------------------------------------------
    // IPAddress::sameSubnet() masks IPv4 and IPv6 subnets
    // -------------------------------------------------------------------------

    #[Test]
    public function ipAddressSameSubnetCoversIpv4AndIpv6Masks(): void
    {
        $v4a = new IPAddress('192.168.10.200');
        self::assertTrue($v4a->sameSubnet('192.168.10.1', 24, 64));
        self::assertFalse($v4a->sameSubnet('192.168.11.1', 24, 64));
        self::assertTrue($v4a->sameSubnet('192.168.11.1', 20, 64));
        self::assertTrue($v4a->sameSubnet('192.168.11.1', 0, 64));

        $v6a = new IPAddress('2001:db8:85a3:00ff:1234:5678:9abc:def0');
        self::assertTrue($v6a->sameSubnet('2001:db8:85a3:00ff::1', 24, 64));
        self::assertFalse($v6a->sameSubnet('2001:db8:85a3:00fe::1', 24, 64));
        self::assertTrue($v6a->sameSubnet('2001:db8:85a3:00fe::1', 24, 56));
    }

    // -------------------------------------------------------------------------
    // GenericHelper::initConfig()
    // -------------------------------------------------------------------------

    #[Test]
    public function genericHelperInitConfigFallsBackToConfigHandlerWhenModuleConfigGlobalIsNull(): void
    {
        $autoload = dirname(__DIR__) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            $autoload = XOOPS_PATH . '/vendor/autoload.php';
        }
        $script = <<<'PHP'
<?php
define('XOOPS_ROOT_PATH', __CORE_ROOT__);
define('XOOPS_PATH', XOOPS_ROOT_PATH . '/xoops_lib');
require_once __AUTOLOAD__;

$systemModule = new class {
    public function getVar(string $key, string $fmt = 's')
    {
        return match ($key) {
            'dirname' => 'system',
            'mid' => 1,
            default => '',
        };
    }
};

function xoops_isActiveModule(string $dirname): bool
{
    return $dirname === 'system';
}

function xoops_getHandler(string $name, bool $optional = false)
{
    global $systemModule;
    if ($name === 'module') {
        return new class($systemModule) {
            public function __construct(private object $mod) {}
            public function getByDirname(string $d): mixed { return $d === 'system' ? $this->mod : false; }
        };
    }
    if ($name === 'config') {
        return new class {
            public function getConfigsByCat(int $cat, int $mid): array
            {
                return $mid === 1 ? ['active_avatars' => 1, 'active_blocksadmin' => 1] : [];
            }
        };
    }
    return false;
}

// 1. Edge/failure case: $xoopsModule is 'system', but $xoopsModuleConfig is null (hasconfig=0)
$GLOBALS['xoopsModule'] = $systemModule;
$GLOBALS['xoopsModuleConfig'] = null;
$helper = \Xmf\Module\Helper::getHelper('system');
$nullGlobalVal = $helper->getConfig('active_avatars', false);

// 2. Happy path: $xoopsModuleConfig IS populated as an array
$GLOBALS['xoopsModuleConfig'] = ['active_avatars' => 99];
$helper2 = new class('system') extends \Xmf\Module\Helper\GenericHelper {};
$arrayGlobalVal = $helper2->getConfig('active_avatars', false);

// 3. Failure case: nonexistent module yields default without fatal
$helperMissing = new class('nonexistent') extends \Xmf\Module\Helper\GenericHelper {};
$missingVal = $helperMissing->getConfig('active_avatars', 'default_val');

echo json_encode([
    'null_global' => $nullGlobalVal,
    'array_global' => $arrayGlobalVal,
    'missing_val' => $missingVal,
], JSON_THROW_ON_ERROR);
PHP;

        $script = strtr($script, [
            '__CORE_ROOT__' => var_export(XOOPS_ROOT_PATH, true),
            '__AUTOLOAD__' => var_export($autoload, true),
        ]);
        $tmp = tempnam(sys_get_temp_dir(), 'xoops_xmf_cfg_');
        self::assertNotFalse($tmp);
        file_put_contents($tmp, $script);

        try {
            $out = [];
            $code = 0;
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tmp) . ' 2>&1', $out, $code);
            $raw = implode("\n", $out);
            self::assertSame(0, $code, "Subprocess failed: {$raw}");
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } finally {
            @unlink($tmp);
        }

        self::assertSame(1, $decoded['null_global']);
        self::assertSame(99, $decoded['array_global']);
        self::assertSame('default_val', $decoded['missing_val']);
    }
}
