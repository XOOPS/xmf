<?php

declare(strict_types=1);

namespace Xmf\Test\Module;

use PHPUnit\Framework\TestCase;
use Xmf\Module\Admin;

/**
 * Regression coverage for Admin::menuIconPath().
 *
 * The method must return a module-RELATIVE icon path so that both 2.5 ModuleAdmin
 * renderers resolve it: renderMenuIndex() detects URLs but addNavigation() blindly
 * prefixes the module URL, so only a relative '../../' value works in both.
 */
final class AdminTest extends TestCase
{
    public function testIconPathIsRelative(): void
    {
        self::assertSame(
            '../../Frameworks/moduleclasses/icons/32/home.png',
            Admin::menuIconPath('home.png')
        );
    }

    public function testEmptyImageGivesTheFolder(): void
    {
        self::assertSame(
            '../../Frameworks/moduleclasses/icons/32/',
            Admin::menuIconPath('')
        );
    }

    public function testLeadingSlashIsStripped(): void
    {
        self::assertSame(
            '../../Frameworks/moduleclasses/icons/32/home.png',
            Admin::menuIconPath('/home.png')
        );
    }
}
