<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Xmf\Database\TableLoad;
use Xmf\Permissions\CoreGroupPermissionGateway;
use Xmf\Permissions\GroupPermissionSynchronizer;
use Xmf\Permissions\PermissionReadException;

/**
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @link      https://xoops.org
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */
final class IncompleteReadTest extends TestCase
{
    #[Test]
    #[TestWith(['groupIds'])]
    #[TestWith(['rightsByItem'])]
    public function handlerOnlyReadsWrapDriverFailure(string $read): void
    {
        $failure = new \PDOException('permission read failed');
        $handler = new class ($failure) {
            public function __construct(private \PDOException $failure) {}
            public function getGroupIds(): array { throw $this->failure; }
            public function getObjects(): array { throw $this->failure; }
            public function deleteByModule(): bool { return false; }
            public function addRight(): bool { return false; }
        };
        $gateway = new CoreGroupPermissionGateway($handler);
        try {
            if ($read === 'groupIds') {
                $gateway->groupIds('view', 4, 1);
            } else {
                $gateway->rightsByItem('view', 1);
            }
            self::fail('The handler failure was swallowed.');
        } catch (PermissionReadException $e) {
            self::assertSame($failure, $e->getPrevious());
        }
    }

    /** Transactional updates remove only obsolete groups and stop on a conflicting edit. */
    #[Test]
    public function coreUpdatesRecheckGrantsBeforeRemovingRows(): void
    {
        if (!class_exists(\mysqli::class)) {
            self::markTestSkipped('The core MySQL driver needs mysqli.');
        }
        $db = new class extends \XoopsTestStubDatabase {
            /** @var list<int> */
            public array $groups = [2, 3];
            /** @var list<string> */
            public array $writes = [];
            /**
             * Clear the statement log between attempts.
             *
             * @return void
             */
            public function resetWrites(): void
            {
                $this->writes = [];
            }
            public function query(string $sql, ?int $limit = null, ?int $start = null): object
            {
                $rows = str_contains($sql, '_LOCK(') ? [[1]]
                    : array_map(static fn (int $id): array => ['gperm_itemid' => 4, 'gperm_groupid' => $id], $this->groups);
                return (object) ['rows' => $rows];
            }
            public function fetchArray($result): array|false { return array_shift($result->rows) ?? false; }
            public function isResultSet($result): bool { return is_object($result); }
            public function freeRecordSet($result): void
            {
                // Simulated rows have no driver resource to free.
            }
            public function errno(): int { return 0; }
            public function exec(string $sql): bool
            {
                $this->writes[] = $sql;
                if (str_starts_with($sql, 'DELETE')) {
                    if (!preg_match("/^DELETE FROM `xoops_group_permission` WHERE gperm_name = 'view' AND gperm_itemid = 4 AND gperm_modid = 1 AND gperm_groupid IN \\(([0-9,]+)\\)$/", $sql, $match)) {
                        return false;
                    }
                    $this->groups = array_values(array_diff($this->groups, explode(',', $match[1])));
                }
                return true;
            }
        };
        $db->conn = new \mysqli();
        $db->allowWebChanges = true;
        $handler = new class ($db) {
            public bool $conflict = false;
            public function __construct(public object $db) {}
            public function getGroupIds(): array { return []; }
            public function deleteByModule(): bool { throw new \LogicException('Unexpected blanket deletion'); }
            public function addRight(string $name, int $item, int $group): bool
            {
                if ($name !== 'view' || $item !== 4) {
                    return false;
                }
                $this->db->groups[] = $group;
                if ($this->conflict) {
                    $this->db->groups[] = 9;
                }
                return true;
            }
        };
        $sync = new GroupPermissionSynchronizer(new CoreGroupPermissionGateway($handler));
        self::assertSame(GroupPermissionSynchronizer::REPLACED, $sync->synchronizeWithOutcome(1, 'view', 4, [3, 4]));
        self::assertStringContainsString('gperm_groupid IN (2)', $db->writes[2]);
        self::assertSame('COMMIT AND NO CHAIN NO RELEASE', $db->writes[3]);
        $db->resetWrites();
        $handler->conflict = true;
        self::assertSame(GroupPermissionSynchronizer::RESTORE_FAILED, $sync->synchronizeWithOutcome(1, 'view', 4, [5]));
        self::assertStringEndsWith('IN (5)', $db->writes[2]);
        self::assertSame('ROLLBACK AND NO CHAIN NO RELEASE', $db->writes[3]);
        self::assertSame([3, 4, 9], $db->groups);
    }

    #[Test]
    #[TestWith(['error'])]
    #[TestWith(['throw'])]
    public function permissionReadsRefusePartialGrants(string $failure): void
    {
        $db = new PartialResultDatabase();
        $handler = new class ($db) {
            public function __construct(public PartialResultDatabase $db) {}
            public function getGroupIds(): array { return []; }
            public int $writes = 0;
            public function deleteByModule(): bool { ++$this->writes; return true; }
            public function addRight(): bool { ++$this->writes; return false; }
        };
        $gateway = new CoreGroupPermissionGateway($handler);
        self::assertSame([], $gateway->groupIds('view', 4, 1));
        $db->failure = $failure;
        try {
            $gateway->rightsByItem('view', 1);
            self::fail('A partial permission result was accepted.');
        } catch (PermissionReadException) {
            self::assertSame(2, $db->freed);
        }
        $outcome = (new GroupPermissionSynchronizer($gateway))->synchronizeWithOutcome(1, 'view', 4, [3]);
        self::assertSame(GroupPermissionSynchronizer::READ_FAILED, $outcome);
        self::assertSame(0, $handler->writes);
    }

    #[Test]
    #[TestWith(['error'])]
    #[TestWith(['throw'])]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function exportKeepsPreviousFileOnFetchFailure(string $failure): void
    {
        // The factory caches its first connection for the life of the process.
        $preload = \XoopsPreload::getInstance();
        $property = new \ReflectionProperty($preload, '_events');
        $events = $property->getValue($preload);
        $events['coreclassdatabasedatabasefactoryconnection'][] = [
            'class_name' => PartialResultDatabase::class,
            'method' => 'selectForFactory',
        ];
        $property->setValue($preload, $events);
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        self::assertInstanceOf(PartialResultDatabase::class, $db);
        self::assertSame([], TableLoad::extractRows('sample'));
        $db->failure = $failure;
        $file = tempnam(sys_get_temp_dir(), 'xmf-export-');
        self::assertIsString($file);
        try {
            file_put_contents($file, 'previous export');
            self::assertFalse(TableLoad::saveTableToYamlFile('sample', $file));
            self::assertSame('previous export', file_get_contents($file));
            self::assertSame(2, $db->freed);
        } finally {
            unlink($file);
        }
    }
}

final class PartialResultDatabase extends \XoopsTestStubDatabase
{
    public string $failure = '';
    public int $freed = 0;
    private bool $sentRow = false;

    public static function selectForFactory(array $args): void
    {
        $args[0] = self::class;
    }

    public function query(string $sql, ?int $limit = null, ?int $start = null): object
    {
        $this->sentRow = false;
        return (object) ['lock' => str_contains($sql, '_LOCK(')];
    }

    public function isResultSet($result): bool
    {
        return is_object($result);
    }

    public function fetchArray($result): array|false
    {
        if ($result->lock) {
            return ['lock' => 1];
        }
        if ($this->failure !== '' && !$this->sentRow) {
            $this->sentRow = true;
            return ['gperm_itemid' => 4, 'gperm_groupid' => 2];
        }
        if ($this->failure === 'throw') {
            throw new \RuntimeException('fetch failed');
        }
        return false;
    }

    public function errno(): int
    {
        return $this->failure === 'error' ? 2013 : 0;
    }

    public function freeRecordSet($result): void
    {
        ++$this->freed;
    }
}
