<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Permissions\GroupPermissionGateway;
use Xmf\Permissions\GroupPermissionSynchronizer;
use Xmf\Permissions\PermissionReadException;

/**
 * synchronize() adds the missing grants before it
 * deletes, and a failed add puts the original grants back,
 * unless a fresh read finds them still in place.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class GroupPermissionSynchronizerRestoreTest extends TestCase
{
    #[Test]
    public function addsBeforeDeletingAndRestoresOnFailure(): void
    {
        $gateway = self::gateway([2, 3]);
        $sync = new GroupPermissionSynchronizer($gateway);

        self::assertSame(GroupPermissionSynchronizer::REPLACED, $sync->synchronizeWithOutcome(4, 'view', 0, [2, 4]));
        self::assertSame([4, 'delete', 2, 4], $gateway->writes);

        $gateway->writes = [];
        $gateway->failAdd = [6];
        self::assertSame(GroupPermissionSynchronizer::RESTORED, $sync->synchronizeWithOutcome(4, 'view', 0, [5, 6]));
        self::assertSame([5, 6, 'delete', 2, 4], $gateway->writes, 'the failed add comes before any delete of the new state');
        self::assertSame([2, 4], $gateway->groups);
    }

    #[Test]
    public function aFailedAddThatChangedNothingDeletesNothing(): void
    {
        $gateway = self::gateway([2]);
        $gateway->failEveryAdd = true;

        $outcome = (new GroupPermissionSynchronizer($gateway))->synchronizeWithOutcome(4, 'view', 0, [3]);

        self::assertSame(GroupPermissionSynchronizer::RESTORED, $outcome);
        self::assertSame([2], $gateway->groups, 'the grant that was there before is still there');
        self::assertSame([3], $gateway->writes, 'a fresh read found the original grants, so nothing was deleted');
    }

    #[Test]
    public function aFailedReadAfterAFailedAddDeletesNothing(): void
    {
        $gateway = self::gateway([2]);
        $gateway->failEveryAdd = true;
        $gateway->readsBeforeFailure = 1;

        $outcome = (new GroupPermissionSynchronizer($gateway))->synchronizeWithOutcome(4, 'view', 0, [3]);

        self::assertSame(GroupPermissionSynchronizer::RESTORE_FAILED, $outcome);
        self::assertSame([2], $gateway->groups, 'the grant that was there before is still there');
        self::assertSame([3], $gateway->writes, 'grants that could not be read again are not deleted');
    }

    #[Test]
    public function aFailedAddThatWroteItsRowIsPutBack(): void
    {
        $gateway = self::gateway([2]);
        $gateway->writeThenFail = [3];

        $outcome = (new GroupPermissionSynchronizer($gateway))->synchronizeWithOutcome(4, 'view', 0, [3]);

        self::assertSame(GroupPermissionSynchronizer::RESTORED, $outcome);
        self::assertSame([2], $gateway->groups);
        self::assertSame([3, 'delete', 2], $gateway->writes, 'a fresh read found the extra row, so the grants were put back');
    }

    #[Test]
    public function aFailedDeleteThatChangedNothingIsReportedAsNotRemoved(): void
    {
        $gateway = self::gateway([2, 3]);
        $gateway->failDelete = true;

        $outcome = (new GroupPermissionSynchronizer($gateway))->synchronizeWithOutcome(4, 'view', 0, [2]);

        self::assertSame(GroupPermissionSynchronizer::NOT_REMOVED, $outcome);
        self::assertSame([2, 3], $gateway->groups);
        self::assertSame(['delete'], $gateway->writes, 'a fresh read found the original grants, so nothing was put back');
    }

    /**
     * A gateway over an in-memory grant list that records every write.
     *
     * @param list<int> $groups the grants at the start
     */
    private static function gateway(array $groups): GroupPermissionGateway
    {
        return new class ($groups) implements GroupPermissionGateway {
            /** @var list<int|string> */
            public array $writes = [];
            /** @var list<int> the groups whose add() returns false */
            public array $failAdd = [];
            /** Every add() returns false. */
            public bool $failEveryAdd = false;
            /** @var list<int> the groups whose add() saves the grant and still returns false */
            public array $writeThenFail = [];
            /** deleteItem() returns false and removes nothing. */
            public bool $failDelete = false;
            /** The number of groupIds() calls that succeed before every later one throws; null: none throws. */
            public ?int $readsBeforeFailure = null;

            /** @param list<int> $groups */
            public function __construct(public array $groups)
            {
            }

            public function groupIds(string $permissionName, int $itemId, int $moduleId): array
            {
                if ($this->readsBeforeFailure !== null && $this->readsBeforeFailure-- <= 0) {
                    throw new PermissionReadException('read failed');
                }

                return $this->groups;
            }

            public function rightsByItem(string $permissionName, int $moduleId): array { return []; }

            public function deleteItem(string $permissionName, int $itemId, int $moduleId): bool
            {
                $this->writes[] = 'delete';
                if ($this->failDelete) {
                    return false;
                }
                $this->groups = [];

                return true;
            }

            public function add(string $permissionName, int $itemId, int $groupId, int $moduleId): bool
            {
                $this->writes[] = $groupId;
                if ($this->failEveryAdd || in_array($groupId, $this->failAdd, true)) {
                    return false;
                }
                $this->groups[] = $groupId;

                return !in_array($groupId, $this->writeThenFail, true);
            }
        };
    }
}
