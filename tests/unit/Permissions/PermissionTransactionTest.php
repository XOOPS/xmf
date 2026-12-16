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
 * @link      https://xoops.org
 */
final class PermissionTransactionTest extends TestCase
{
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
        yield 'already granted' => ['', [3, 2], Sync::UNCHANGED, [2, 3], 'COMMIT'];
        yield 'replace obsolete grant' => ['', [3, 4], Sync::REPLACED, [3, 4], 'COMMIT'];
        yield 'undo partial addition' => ['', [5, 6], Sync::RESTORED, [2, 3], 'ROLLBACK'];
        yield 'refused start' => ['START', [5], Sync::READ_FAILED, [2, 3], 'START TRANSACTION'];
        yield 'isolation error' => ['throw-SET', [5], Sync::READ_FAILED, [2, 3], self::ISOLATION];
        yield 'failed read' => ['read', [5], Sync::READ_FAILED, [2, 3], 'ROLLBACK'];
        yield 'refused deletion' => ['DELETE', [3], Sync::NOT_REMOVED, [2, 3], 'ROLLBACK'];
        yield 'rollback error' => ['throw-ROLLBACK', [6], Sync::RESTORE_FAILED, [2, 3], 'ROLLBACK'];
        yield 'commit error' => ['throw-COMMIT', [], Sync::RESTORE_FAILED, [], 'ROLLBACK'];
    }

    /**
     * Keep the stand-in for the global core class local to each scenario.
     *
     * @param list<int> $desired
     * @param list<int> $remaining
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
            public function __construct(public PermissionConnection $db) {}
            public function getGroupIds(): never { throw new \LogicException('Expected a checked read.'); }
            public function deleteByModule(): never { throw new \LogicException('Unexpected blanket delete.'); }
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
                'COMMIT',
            ], $db->statements);
        }
    }
}
