<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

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
    /** Keep the stand-in for the global core class local to this process. */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTransactionOutcomesAndCompensation(): void
    {
        if (!class_exists(\mysqli::class) || class_exists('XoopsMySQLDatabase')) {
            self::markTestSkipped('Requires mysqli without an existing core bootstrap.');
        }
        $db = new class {
            public bool $allowWebChanges = true;
            public array $groups = [2, 3];
            public array $writes = [];
            public string $fail = '';
            public \mysqli $conn;
            public function prefix(string $table): string { return 'test_' . $table; }
            public function quote(string $value): string { return "'" . $value . "'"; }
            public function errno(): int { return 0; }
            public function isResultSet($result): bool { return is_object($result); }
            public function fetchArray($result): ?array { return array_shift($result->rows); }
            public function freeRecordSet($result): void { unset($result->rows); }
            public function query(string $sql): object|false
            {
                if (str_contains($sql, '_LOCK(')) {
                    return (object) ['rows' => [[1]]];
                }
                if ($this->fail === 'read') {
                    return false;
                }
                $rows = array_map(static fn (int $id): array => ['gperm_itemid' => 4, 'gperm_groupid' => $id], $this->groups);
                return (object) ['rows' => $rows];
            }
            public function exec(string $sql): bool
            {
                $this->writes[] = $sql;
                $verb = explode(' ', $sql)[0];
                if ($this->fail === 'throw-' . $verb) {
                    throw new \mysqli_sql_exception('driver failure');
                }
                if ($this->fail === $verb) {
                    return false;
                }
                if ($verb === 'DELETE') {
                    $where = "DELETE FROM `test_group_permission` WHERE gperm_name = 'view' AND gperm_itemid = 4 AND gperm_modid = 1 AND gperm_groupid IN ";
                    if (!str_starts_with($sql, $where) || !preg_match('/^\(([0-9,]+)\)$/', substr($sql, strlen($where)), $matches)) {
                        return false;
                    }
                    $this->groups = array_values(array_diff($this->groups, explode(',', $matches[1])));
                }
                return true;
            }
        };
        class_alias($db::class, 'XoopsMySQLDatabase');
        $db->conn = new \mysqli();
        $handler = new class ($db) {
            public function __construct(public object $db) {}
            public function getGroupIds(): array { throw new \LogicException('Expected a checked read.'); }
            public function deleteByModule(): bool { throw new \LogicException('Unexpected blanket delete.'); }
            public function addRight(string $name, int $item, int $group, int $module): bool
            {
                if ([$name, $item, $module] !== ['view', 4, 1] || $group === 6) {
                    return false;
                }
                $this->db->groups[] = $group;
                return true;
            }
        };
        $gateway = new CoreGroupPermissionGateway($handler);
        $sync = new Sync($gateway);
        $replace = static fn (array $groups): string => $sync->synchronizeWithOutcome(1, 'view', 4, $groups);
        $db->allowWebChanges = false;
        self::assertSame(Sync::READ_FAILED, $replace([4]));
        self::assertSame([], $db->writes);
        $db->allowWebChanges = true;
        self::assertSame(Sync::UNCHANGED, $replace([3, 2]));
        self::assertSame(Sync::REPLACED, $replace([3, 4]));
        self::assertSame([3, 4], $db->groups);
        self::assertSame('COMMIT', end($db->writes));
        self::assertSame(Sync::RESTORED, $replace([5, 6]));
        self::assertSame([3, 4], $db->groups);
        self::assertSame('ROLLBACK', end($db->writes));
        foreach (['START', 'throw-SET', 'read'] as $failure) {
            $db->fail = $failure;
            self::assertSame(Sync::READ_FAILED, $replace([5]));
            self::assertSame([3, 4], $db->groups);
        }
        $db->fail = 'DELETE';
        self::assertSame(Sync::NOT_REMOVED, $replace([4]));
        $db->fail = 'throw-ROLLBACK';
        self::assertSame(Sync::RESTORE_FAILED, $replace([6]));
        $db->fail = 'throw-COMMIT';
        self::assertSame(Sync::RESTORE_FAILED, $replace([]));
        self::assertSame('ROLLBACK', end($db->writes));
    }
}
