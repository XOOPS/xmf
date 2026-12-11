<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Module\Helper\Permission;

/**
 * checkPermission() keeps its release signature; a given group id or list is
 * checked with checkPermissionForGroups(), through the core handler's checkRight() for the
 * helper's module with the admin-group bypass on.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
#[CoversClass(Permission::class)]
final class PermissionForGroupsTest extends TestCase
{
    /** @var list<array{0: string, 1: int, 2: mixed, 3: int, 4: bool}> */
    private array $calls = [];

    private function helper(): Permission
    {
        $helper = (new \ReflectionClass(Permission::class))->newInstanceWithoutConstructor();
        $calls = &$this->calls;
        $handler = new class ($calls) {
            /** @param list<array<int, mixed>> $calls */
            public function __construct(private array &$calls)
            {
            }

            public function checkRight(string $name, int $itemId, mixed $groups, int $moduleId, bool $trueIfAdmin): bool
            {
                $this->calls[] = [$name, $itemId, $groups, $moduleId, $trueIfAdmin];

                return in_array(2, (array) $groups, true);
            }
        };
        foreach (['mid' => 7, 'dirname' => 'demo', 'permissionHandler' => $handler] as $name => $value) {
            $property = new \ReflectionProperty(Permission::class, $name);
            $property->setValue($helper, $value);
        }

        return $helper;
    }

    #[Test]
    public function theReleaseSignatureIsKept(): void
    {
        self::assertSame(3, (new \ReflectionMethod(Permission::class, 'checkPermission'))->getNumberOfParameters());
    }

    #[Test]
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function currentUserAndGuestGroupsReachTheHandler(): void
    {
        $helper = $this->helper();
        $GLOBALS['xoopsUser'] = new class {
            public function getGroups(): array { return [7, 2]; }
        };
        self::assertTrue($helper->checkPermission('view', '5', false));
        $GLOBALS['xoopsUser'] = null;
        self::assertFalse($helper->checkPermission('edit', 8));
        self::assertSame([['view', 5, [7, 2], 7, false], ['edit', 8, XOOPS_GROUP_ANONYMOUS, 7, true]], $this->calls);
    }

    #[Test]
    public function theGivenGroupsAreCheckedWithTheAdminBypass(): void
    {
        $helper = $this->helper();
        self::assertTrue($helper->checkPermissionForGroups('view', 5, [3, 2]));
        self::assertFalse($helper->checkPermissionForGroups('view', 5, 3));
        self::assertSame([['view', 5, [3, 2], 7, true], ['view', 5, [3], 7, true]], $this->calls);
    }

    #[Test]
    public function entriesThatAreNotPositiveIntegersAreDropped(): void
    {
        $helper = $this->helper();
        self::assertTrue($helper->checkPermissionForGroups('view', 5, ['2', 0, -1, '2x', 1.5, null]));
        self::assertSame([['view', 5, [2], 7, true]], $this->calls, 'digit strings (XoopsUser::getGroups()) count');
    }

    #[Test]
    public function anEmptyListIsFalseWithoutAQuery(): void
    {
        $helper = $this->helper();
        self::assertFalse($helper->checkPermissionForGroups('view', 5, []));
        self::assertFalse($helper->checkPermissionForGroups('view', 5, [0, 'x']));
        self::assertSame([], $this->calls);
    }
}
