<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\ItemPermission;

final class ItemPermissionTest extends TestCase
{
    protected function setUp(): void
    {
        // The database answers 1, so the lock of the item is granted.
        $database = new class () extends \XoopsDatabase {
            public function query(string $sql): object
            {
                return new \stdClass();
            }

            public function fetchArray($result): array
            {
                return [1];
            }
        };
        $GLOBALS['xoops_test_handlers']['groupperm'] = new class ($database) extends \XoopsGrouppermHandler {
            public function __construct(\XoopsDatabase $db)
            {
                $this->db = $db;
            }
        };
        $GLOBALS['xoops_test_handlers']['module'] = new class () extends \XoopsModuleHandler {
            public function getByDirname(string $dirname): \XoopsModule|false
            {
                $module = new \XoopsModule();
                $module->setVar('mid', 7);

                return $module;
            }
        };
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['xoops_test_handlers']['groupperm'], $GLOBALS['xoops_test_handlers']['module']);
    }

    public function testNothingGrantedIsDenied(): void
    {
        $perm = new ItemPermission('mymodule', 'view');

        self::assertFalse($perm->accessGranted('view', 1, 2));
    }

    public function testSaveReplacesTheGroupsOfAnItem(): void
    {
        $perm = new ItemPermission('mymodule', 'view');

        self::assertTrue($perm->savePermissions(1, [1, 2], 'view'));
        self::assertTrue($perm->savePermissions(1, [3], 'view'));

        self::assertFalse($perm->accessGranted('view', 1, 2));
        self::assertTrue($perm->accessGranted('view', 1, 3));
    }

    public function testItemZeroIsNeverGranted(): void
    {
        $perm = new ItemPermission('mymodule', 'view');
        $perm->savePermissions(1, [2], 'view');

        self::assertFalse($perm->accessGranted('view', 0, 2));
    }

    public function testDeletePermissionsRemovesTheItemRows(): void
    {
        $perm = new ItemPermission('mymodule', 'view');
        $perm->savePermissions(1, [2], 'view');

        self::assertTrue($perm->deletePermissions(1));
        self::assertFalse($perm->accessGranted('view', 1, 2));
    }

    public function testAnUnknownModuleWritesNothing(): void
    {
        $GLOBALS['xoops_test_handlers']['module'] = new class extends \XoopsModuleHandler {
            public function getByDirname(string $dirname): \XoopsModule|false
            {
                return false;
            }
        };
        try {
            $perm = new ItemPermission('missing', 'view');
            self::assertFalse($perm->savePermissions(1, [2], 'view'));
            self::assertFalse($perm->deletePermissions(1));
            self::assertFalse($perm->accessGranted('view', 1, 2));
        } finally {
            unset($GLOBALS['xoops_test_handlers']['module']);
        }
    }

    public function testDeleteWithoutAPermissionNameFails(): void
    {
        self::assertFalse((new ItemPermission('mymodule'))->deletePermissions(1));
    }
}
