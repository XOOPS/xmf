<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Module\Helper;
use Xmf\Module\Helper\GenericHelper;

/**
 * GenericHelper::initConfig() takes $xoopsModuleConfig for the current module only when
 * the core loaded it.
 *
 * "Loaded" means the global is an array: the core assigns it only from
 * XoopsConfigHandler::getConfigsByCat(), which always returns an array, and only for a
 * module with hasconfig/hascomments(/hasnotification on the front end). An empty array is
 * a loaded answer (a module with no options); unset, null or any other non-array means not
 * loaded, and the helper reads the database. The system module has none of those flags,
 * so on a system admin page the global is unset and every getConfig('active_*') used to
 * read as missing.
 *
 * The database branch is the only one that asks the helper's module for its 'mid', so the
 * spy module's mid-read count tells whether a database query was made.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
#[CoversClass(GenericHelper::class)]
final class GenericHelperConfigTest extends TestCase
{
    private bool $hadModule = false;

    private bool $hadConfig = false;

    private mixed $savedModule = null;

    private mixed $savedConfig = null;

    protected function setUp(): void
    {
        $this->hadModule   = array_key_exists('xoopsModule', $GLOBALS);
        $this->hadConfig   = array_key_exists('xoopsModuleConfig', $GLOBALS);
        $this->savedModule = $GLOBALS['xoopsModule'] ?? null;
        $this->savedConfig = $GLOBALS['xoopsModuleConfig'] ?? null;
        $GLOBALS['xoopsModule'] = $this->module('system');
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['xoopsModule'], $GLOBALS['xoopsModuleConfig']);
        if ($this->hadModule) {
            $GLOBALS['xoopsModule'] = $this->savedModule;
        }
        if ($this->hadConfig) {
            $GLOBALS['xoopsModuleConfig'] = $this->savedConfig;
        }
    }

    #[Test]
    public function anUnsetConfigReadsTheDatabase(): void
    {
        unset($GLOBALS['xoopsModuleConfig']);
        $module = $this->module('system');

        // The test config handler answers [], the database answer.
        $this->assertSame([], $this->helper($module)->getConfig());
        $this->assertSame(1, $module->midReads);
    }

    #[Test]
    public function aNullConfigReadsTheDatabase(): void
    {
        $GLOBALS['xoopsModuleConfig'] = null;
        $module = $this->module('system');

        $this->assertSame([], $this->helper($module)->getConfig());
        $this->assertSame(1, $module->midReads);
    }

    #[Test]
    public function anEmptyArrayFromAModuleWithoutOptionsIsUsedWithoutAQuery(): void
    {
        $GLOBALS['xoopsModuleConfig'] = [];
        $module = $this->module('system');
        $helper = $this->helper($module);

        $this->assertSame([], $helper->getConfig());
        $this->assertSame('fallback', $helper->getConfig('active_users', 'fallback'));
        $this->assertSame(0, $module->midReads);
    }

    #[Test]
    public function aLoadedConfigIsUsedWithoutAQuery(): void
    {
        $GLOBALS['xoopsModuleConfig'] = ['active_users' => 1];
        $module = $this->module('system');
        $helper = $this->helper($module);

        $this->assertSame(1, $helper->getConfig('active_users'));
        $this->assertSame(['active_users' => 1], $helper->getConfig());
        $this->assertSame(0, $module->midReads);
    }

    #[Test]
    public function anotherModulesLoadedConfigIsNotTaken(): void
    {
        $GLOBALS['xoopsModule']       = $this->module('news');
        $GLOBALS['xoopsModuleConfig'] = ['active_users' => 1];
        $module = $this->module('system');

        $this->assertSame([], $this->helperOfAnotherModule($module)->getConfig());
        $this->assertSame(1, $module->midReads);
    }

    /** Public API: a helper built without a dirname is the current module's ($GLOBALS['xoopsModule']). */
    private function helper(object $module): GenericHelper
    {
        $GLOBALS['xoopsModule'] = $module;

        return new Helper();
    }

    /** A helper for $module while another module is current (needs a module object injected). */
    private function helperOfAnotherModule(object $module): GenericHelper
    {
        return new class ($module) extends GenericHelper {
            public function __construct(object $module)
            {
                $this->dirname = $module->getVar('dirname');
                $this->module  = $module;
            }

            public function addLog($log)
            {
            }
        };
    }

    private function module(string $dirname): object
    {
        return new class ($dirname) {
            public int $midReads = 0;

            public function __construct(private string $dirname)
            {
            }

            public function getVar($key)
            {
                if ('mid' === $key) {
                    ++$this->midReads;
                }

                return 'dirname' === $key ? $this->dirname : 1;
            }
        };
    }
}
