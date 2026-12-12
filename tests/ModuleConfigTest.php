<?php

declare(strict_types=1);

namespace Xmf\Module\Helper;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xmf\Module\Helper;

/**
 * A module helper reads the current module's options from the database or keeps the
 * options the request already loaded.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class ModuleConfigTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCurrentSystemModuleReadsStoredSettingsWithoutGlobalConfig(): void
    {
        function xoops_getHandler(string $name): object
        {
            TestCase::assertSame('config', $name);

            return new class {
                public function getConfigsByCat(int $category, int $module): array
                {
                    TestCase::assertSame(0, $category);
                    TestCase::assertSame(1, $module);
                    return ['active_users' => 1, 'active_banners' => 0];
                }
            };
        }

        unset($GLOBALS['xoopsModuleConfig']);
        $GLOBALS['xoopsModule'] = new \XoopsModule();
        $GLOBALS['xoopsModule']->setVar('dirname', 'system');
        $GLOBALS['xoopsModule']->setVar('mid', 1);

        $helper = new Helper();
        self::assertSame(1, $helper->getConfig('active_users', false));
        self::assertSame(0, $helper->getConfig('active_banners', false));
        self::assertSame(false, $helper->getConfig('missing', false));
    }

    public function testCurrentModuleKeepsRuntimeConfigOverrides(): void
    {
        $module = new \XoopsModule();
        $module->setVar('dirname', 'profile');
        $previousModule = $GLOBALS['xoopsModule'] ?? null;
        $previousConfig = $GLOBALS['xoopsModuleConfig'] ?? null;

        try {
            $GLOBALS['xoopsModule'] = $module;
            $GLOBALS['xoopsModuleConfig'] = ['field_limit' => 0];
            self::assertSame(0, (new Helper())->getConfig('field_limit', false));
        } finally {
            $GLOBALS['xoopsModule'] = $previousModule;
            $GLOBALS['xoopsModuleConfig'] = $previousConfig;
        }
    }
}
