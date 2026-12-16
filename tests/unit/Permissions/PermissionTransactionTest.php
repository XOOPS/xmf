<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xmf\Permissions\CoreGroupPermissionGateway;
use Xmf\Permissions\GroupPermissionSynchronizer as Sync;

/**
 * Checked database writes without a live database or XOOPS installation.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class PermissionTransactionTest extends TestCase
{
    private const COMMIT = 'COMMIT AND NO CHAIN NO RELEASE';
    private const ROLLBACK = 'ROLLBACK AND NO CHAIN NO RELEASE';
    private const ISOLATION = 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ';

    /**
     * Each row starts with grants 2 and 3. The stub models immediate writes,
     * so a failed commit leaves the final state unconfirmed.
     *
     * @return iterable<string, array{string, list<int>, string, list<int>, string|null}>
     */
    public static function outcomes(): iterable
    {
        yield 'read-only request' => ['denied', [4], Sync::READ_FAILED, [2, 3], null];
        yield 'already granted' => ['', [3, 2], Sync::UNCHANGED, [2, 3], self::COMMIT];
        yield 'replace obsolete grant' => ['', [3, 4], Sync::REPLACED, [3, 4], self::COMMIT];
        yield 'undo partial addition' => ['', [5, 6], Sync::RESTORED, [2, 3], self::ROLLBACK];
        yield 'refused start' => ['START', [5], Sync::READ_FAILED, [2, 3], 'START TRANSACTION'];
        yield 'isolation error' => ['throw-SET', [5], Sync::READ_FAILED, [2, 3], self::ISOLATION];
        yield 'failed read' => ['read', [5], Sync::READ_FAILED, [2, 3], self::ROLLBACK];
        yield 'refused deletion' => ['DELETE', [3], Sync::NOT_REMOVED, [2, 3], self::ROLLBACK];
        yield 'rollback error' => ['throw-ROLLBACK', [6], Sync::RESTORE_FAILED, [2, 3], self::ROLLBACK];
        yield 'commit error' => ['throw-COMMIT', [], Sync::RESTORE_FAILED, [], self::ROLLBACK];
    }

    /**
     * Keep the stand-in for the global core class local to each scenario.
     *
     * @param string      $failure   driver failure to simulate
     * @param list<int>   $desired   requested grants
     * @param string      $expected synchronizer outcome
     * @param list<int>   $remaining grants visible after the operation
     * @param string|null $last      final statement, or null for a refused request
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError if the operation differs from the scenario
     */
    #[DataProvider('outcomes')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTransactionOutcome(string $failure, array $desired, string $expected, array $remaining, ?string $last): void
    {
        if (!class_exists(\mysqli::class) || class_exists('XoopsMySQLDatabase')) {
            self::markTestSkipped('Requires mysqli without an existing core bootstrap.');
        }
        class_alias(PermissionConnection::class, 'XoopsMySQLDatabase');
        $db = new PermissionConnection($failure);
        $handler = new class ($db) {
            /**
             * @param PermissionConnection $db connection under test
             */
            public function __construct(public PermissionConnection $db) {}
            /**
             * @return never
             * @throws \LogicException if the checked read is bypassed
             */
            public function getGroupIds(): never { throw new \LogicException('Expected a checked read.'); }
            /**
             * @return never
             * @throws \LogicException if a blanket deletion is attempted
             */
            public function deleteByModule(): never { throw new \LogicException('Unexpected blanket delete.'); }
            /**
             * @param string $name permission name
             * @param int $item item ID
             * @param int $group group ID
             * @param int $module module ID
             * @return bool
             */
            public function addRight(string $name, int $item, int $group, int $module): bool
            {
                if ([$name, $item, $module] !== ['view', 4, 1] || $group === 6) {
                    return false;
                }
                $this->db->groups[] = $group;
                return true;
            }
        };
        $sync = new Sync(new CoreGroupPermissionGateway($handler));
        self::assertSame($expected, $sync->synchronizeWithOutcome(1, 'view', 4, $desired));
        self::assertSame($remaining, $db->groups);
        self::assertSame($last, $db->statements[array_key_last($db->statements)] ?? null);

        if ($expected === Sync::REPLACED) {
            $read = "SELECT gperm_itemid, gperm_groupid FROM test_group_permission WHERE gperm_name = 'view' AND gperm_modid = 1 AND gperm_itemid = 4";
            self::assertSame([
                self::ISOLATION,
                'START TRANSACTION',
                $read . ' FOR UPDATE',
                $read,
                "DELETE FROM `test_group_permission` WHERE gperm_name = 'view' AND gperm_itemid = 4 AND gperm_modid = 1 AND gperm_groupid IN (2)",
                $read,
                self::COMMIT,
            ], $db->statements);
        }
    }
}
