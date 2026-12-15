<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Permissions\CoreGroupPermissionGateway;
use Xmf\Permissions\GroupPermissionGateway;
use Xmf\Permissions\GroupPermissionSynchronizer;
use Xmf\Permissions\PermissionReadException;

/**
 * A module id below 1, a negative item id or a blank permission
 * name throws before anything is read; synchronize() delegates and throws too. An unknown
 * positive module id is not detected. withItemLock() returns the named keys locked and result;
 * without a granted lock (here: no handler connection, and core's test connection grants none)
 * it fails closed and the operation does not run.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
#[CoversClass(GroupPermissionSynchronizer::class)]
#[CoversClass(CoreGroupPermissionGateway::class)]
final class GroupPermissionSynchronizerInputTest extends TestCase
{
    /** @var list<string> */
    private array $calls = [];

    #[Test]
    public function legacyPermissionHelperReturnsFalseForInvalidTargets(): void
    {
        $helper = new class extends \Xmf\Module\Helper\Permission {
            public function __construct()
            {
                $this->mid = 1;
            }
        };
        self::assertFalse($helper->savePermissionForItem('', 0, []));
        self::assertFalse($helper->savePermissionForItem('  ', 0, []));
        self::assertFalse($helper->savePermissionForItem('read', -1, []));
    }

    private function gateway(): GroupPermissionGateway
    {
        $calls = &$this->calls;

        return new class ($calls) implements GroupPermissionGateway {
            /** @param list<string> $calls */
            public function __construct(private array &$calls)
            {
            }

            public function groupIds(string $permissionName, int $itemId, int $moduleId): array
            {
                $this->calls[] = "read $moduleId";

                return [];
            }

            public function rightsByItem(string $permissionName, int $moduleId): array
            {
                return [];
            }

            public function deleteItem(string $permissionName, int $itemId, int $moduleId): bool
            {
                $this->calls[] = "delete $moduleId";

                return true;
            }

            public function add(string $permissionName, int $itemId, int $groupId, int $moduleId): bool
            {
                $this->calls[] = "add $moduleId $groupId";

                return true;
            }
        };
    }

    /** @return iterable<string, array{int, string, int}> */
    public static function invalidInput(): iterable
    {
        yield 'module id 0' => [0, 'view', 1];
        yield 'negative module id' => [-1, 'view', 1];
        yield 'negative item id' => [1, 'view', -1];
        yield 'empty name' => [1, '', 1];
        yield 'blank name' => [1, '  ', 1];
    }

    #[Test]
    #[DataProvider('invalidInput')]
    public function invalidInputThrowsBeforeAnythingIsRead(int $moduleId, string $name, int $itemId): void
    {
        $synchronizer = new GroupPermissionSynchronizer($this->gateway());

        foreach (['synchronizeWithOutcome', 'synchronize'] as $method) {
            try {
                $synchronizer->$method($moduleId, $name, $itemId, [2]);
                self::fail("$method() accepted invalid input");
            } catch (\InvalidArgumentException) {
            }
        }

        self::assertSame([], $this->calls);
    }

    #[Test]
    public function unknownPositiveModuleIdIsNotDetected(): void
    {
        $synchronizer = new GroupPermissionSynchronizer($this->gateway());

        self::assertSame(GroupPermissionSynchronizer::UNCHANGED, $synchronizer->synchronizeWithOutcome(99999, 'view', 0, []));
        self::assertSame(GroupPermissionSynchronizer::REPLACED, $synchronizer->synchronizeWithOutcome(99999, 'view', 0, [2]));
        self::assertContains('add 99999 2', $this->calls);
    }

    #[Test]
    public function aHandlerReadThatGivesNoListIsAFailedRead(): void
    {
        $handler = new class () {
            public function getGroupIds(): bool { return false; }
            public function deleteByModule(): bool { return true; }
            public function addRight(): bool { return true; }
        };

        try {
            (new CoreGroupPermissionGateway($handler))->groupIds('view', 4, 1);
            self::fail('a read that gave no list returned');
        } catch (PermissionReadException $e) {
            self::assertInstanceOf(\UnexpectedValueException::class, $e->getPrevious());
        }
    }

    #[Test]
    public function whiteSpaceAroundTheNameIsDroppedForEveryReadAndWrite(): void
    {
        $gateway = new class () implements GroupPermissionGateway {
            /** @var array<string, list<int>> permission name => group ids of item 7 */
            public array $grants = ['view' => [2]];

            public function groupIds(string $permissionName, int $itemId, int $moduleId): array
            {
                return $this->grants[$permissionName] ?? [];
            }

            public function rightsByItem(string $permissionName, int $moduleId): array
            {
                return [];
            }

            public function deleteItem(string $permissionName, int $itemId, int $moduleId): bool
            {
                unset($this->grants[$permissionName]);

                return true;
            }

            public function add(string $permissionName, int $itemId, int $groupId, int $moduleId): bool
            {
                $this->grants[$permissionName][] = $groupId;

                return true;
            }
        };
        $synchronizer = new GroupPermissionSynchronizer($gateway);

        self::assertSame(GroupPermissionSynchronizer::REPLACED, $synchronizer->synchronizeWithOutcome(1, " view\t", 7, []));
        self::assertSame([], $gateway->grants);

        self::assertSame(GroupPermissionSynchronizer::REPLACED, $synchronizer->synchronizeWithOutcome(1, ' view', 7, [3]));
        self::assertSame(['view' => [3]], $gateway->grants);
    }

    #[Test]
    public function theCoreGatewayDropsWhiteSpaceAroundTheNameForEveryCall(): void
    {
        $handler = new class () {
            /** @var list<string> */
            public array $names = [];

            public function getGroupIds(string $name): array
            {
                $this->names[] = $name;

                return [];
            }

            public function getObjects(object $criteria): array
            {
                return [];
            }

            public function deleteByModule(int $moduleId, string $name): bool
            {
                $this->names[] = $name;

                return true;
            }

            public function addRight(string $name): bool
            {
                $this->names[] = $name;

                return true;
            }
        };
        $gateway = new CoreGroupPermissionGateway($handler);

        $gateway->groupIds(' view', 7, 1);
        $gateway->deleteItem("view\n", 7, 1);
        $gateway->add("\tview ", 7, 2, 1);

        self::assertSame(['view', 'view', 'view'], $handler->names);
    }

    #[Test]
    public function aMissingCriteriaClassIsAFailedRead(): void
    {
        if (class_exists(\CriteriaCompo::class)) {
            self::markTestSkipped('XOOPS core is loaded');
        }
        $handler = new class () {
            public function getGroupIds(): array { return []; }
            public function getObjects(): array { return []; }
            public function deleteByModule(): bool { return true; }
            public function addRight(): bool { return true; }
        };

        try {
            (new CoreGroupPermissionGateway($handler))->rightsByItem(" view\n", 1);
            self::fail('a read without the Criteria classes returned');
        } catch (PermissionReadException $e) {
            self::assertInstanceOf(\Error::class, $e->getPrevious());
            // the read already had the trimmed name
            self::assertStringContainsString('"view" grants', $e->getMessage());
        }
    }

    #[Test]
    public function withItemLockFailsClosedWithoutAGrantedLock(): void
    {
        $handler = new class () {
            public function getGroupIds(): array { return []; }
            public function getObjects(): array { return []; }
            public function deleteByModule(): bool { return true; }
            public function addRight(): bool { return true; }
        };

        $ran = false;

        // The fallback connection installs the logger's handlers only on first use.
        $previousError = set_error_handler(null);
        restore_error_handler();
        $previousException = set_exception_handler(null);
        restore_exception_handler();
        try {
            $run = (new CoreGroupPermissionGateway($handler))->withItemLock(1, 2, static function () use (&$ran): string {
                $ran = true;

                return 'done';
            });
        } finally {
            $currentError = set_error_handler(null);
            restore_error_handler();
            if ($currentError !== $previousError) {
                restore_error_handler();
            }
            $currentException = set_exception_handler(null);
            restore_exception_handler();
            if ($currentException !== $previousException) {
                restore_exception_handler();
            }
        }

        self::assertSame(['locked' => false, 'result' => null], $run);
        self::assertFalse($ran);
    }

    #[Test]
    public function fromXoopsWithoutXoopsThrowsTheDocumentedException(): void
    {
        if (function_exists('xoops_getHandler')) {
            self::markTestSkipped('XOOPS core is loaded');
        }
        $this->expectException(\RuntimeException::class);
        CoreGroupPermissionGateway::fromXoops();
    }
}
