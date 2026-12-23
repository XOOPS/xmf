<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\GroupPermissionMatrixSynchronizer;

require_once __DIR__ . '/InMemoryGroupPermissionGateway.php';

final class GroupPermissionMatrixSynchronizerTest extends TestCase
{
    public function testSynchronizesSelectedGroupsAndRequiredGroups(): void
    {
        $gateway = new InMemoryGroupPermissionGateway();
        $gateway->grant(7, 'conduit_view', 1, 3);
        $synchronizer = new GroupPermissionMatrixSynchronizer($gateway);

        self::assertTrue($synchronizer->synchronize(
            7,
            ['conduit_view', 'conduit_publish'],
            [1, 2, 3],
            [
                'conduit_view' => ['2' => '1', '999' => '1'],
                'conduit_publish' => ['3' => '1'],
                'unknown' => ['2' => '1'],
            ],
            [1],
        ));

        self::assertSame([1, 2], $gateway->groupIds('conduit_view', 1, 7), 'group 3 removed, 999 not allowed');
        self::assertSame([1, 3], $gateway->groupIds('conduit_publish', 1, 7));
        self::assertSame([], $gateway->groupIds('unknown', 1, 7));
    }

    public function testWritesTheGivenItemOnly(): void
    {
        $gateway = new InMemoryGroupPermissionGateway();
        $gateway->grant(7, 'view', 1, 2);

        self::assertTrue((new GroupPermissionMatrixSynchronizer($gateway))->synchronize(7, ['view'], [2, 3], ['view' => [3 => '1']], [], 5));

        self::assertSame([3], $gateway->groupIds('view', 5, 7));
        self::assertSame([2], $gateway->groupIds('view', 1, 7));
    }

    public function testRejectsInvalidModuleId(): void
    {
        $synchronizer = new GroupPermissionMatrixSynchronizer(new InMemoryGroupPermissionGateway());

        self::assertFalse($synchronizer->synchronize(0, ['view'], [1], [], [1]));
    }
}
