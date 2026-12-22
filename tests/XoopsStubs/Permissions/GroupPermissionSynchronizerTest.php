<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\GroupPermissionGateway;
use Xmf\Permissions\GroupPermissionSynchronizer;

final class GroupPermissionSynchronizerTest extends TestCase
{
    public function testIsIdempotentAndUsesExplicitModuleId(): void
    {
        $gateway = new MemoryPermissionGateway([2, 1]);
        $service = new GroupPermissionSynchronizer($gateway);

        self::assertTrue($service->synchronize(14, 'quotes_view', 9, [1, 2, 2]));
        self::assertSame(0, $gateway->deletes);
        self::assertSame(0, $gateway->adds);
        self::assertSame([14, 'quotes_view', 9], $gateway->lastLookup);
    }

    public function testRestoresOriginalAssignmentWhenAnAddFails(): void
    {
        $gateway = new MemoryPermissionGateway([1, 2], failOnGroup: 4);
        $service = new GroupPermissionSynchronizer($gateway);

        self::assertFalse($service->synchronize(14, 'quotes_view', 9, [3, 4]));
        self::assertSame([1, 2], $gateway->groups);
    }
}

final class MemoryPermissionGateway implements GroupPermissionGateway
{
    /** @var list<int> */
    public array $groups;
    public int $deletes = 0;
    public int $adds = 0;
    /** @var array{int, string, int}|null */
    public ?array $lastLookup = null;

    /** @param list<int> $groups */
    public function __construct(array $groups, private readonly ?int $failOnGroup = null)
    {
        $this->groups = $groups;
    }

    public function groupIds(string $permissionName, int $itemId, int $moduleId): array
    {
        $this->lastLookup = [$moduleId, $permissionName, $itemId];

        return $this->groups;
    }

    public function rightsByItem(string $permissionName, int $moduleId): array
    {
        return $this->groups === [] ? [] : [0 => $this->groups];
    }

    public function deleteItem(string $permissionName, int $itemId, int $moduleId): bool
    {
        ++$this->deletes;
        $this->groups = [];

        return true;
    }

    public function add(string $permissionName, int $itemId, int $groupId, int $moduleId): bool
    {
        ++$this->adds;
        if ($groupId === $this->failOnGroup) {
            return false;
        }
        $this->groups[] = $groupId;
        sort($this->groups, SORT_NUMERIC);

        return true;
    }
}
