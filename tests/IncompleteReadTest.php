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
