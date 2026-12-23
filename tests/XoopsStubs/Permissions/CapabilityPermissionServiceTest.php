<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\CapabilityAssignmentStore;
use Xmf\Permissions\CapabilityPermissionService;
use Xmf\Permissions\PermissionAssignment;
use Xmf\Permissions\PermissionDecision;
use Xmf\Permissions\PermissionScope;
use Xmf\Permissions\PermissionScopeStore;
use Xmf\Permissions\PermissionSubjectType;

require_once __DIR__ . '/InMemoryGroupPermissionGateway.php';

final class CapabilityPermissionServiceTest extends TestCase
{
    private InMemoryGroupPermissionGateway $groups;
    private CapabilityAssignmentStore $assignments;
    private PermissionScopeStore $scopes;
    private CapabilityPermissionService $service;

    /** Categories: 10 (top) > 11 > 12; 20 (top). */
    private PermissionScope $categories;

    protected function setUp(): void
    {
        $db = \XoopsSqliteDatabase::create('xoops');
        $this->groups = new InMemoryGroupPermissionGateway();
        $this->assignments = new CapabilityAssignmentStore($db);
        $this->scopes = new PermissionScopeStore($db);
        self::assertTrue($this->assignments->ensureSchema() && $this->scopes->ensureSchema());
        $this->service = new CapabilityPermissionService($this->groups, $this->assignments, $this->scopes, 3);
        $this->categories = new PermissionScope('category', static fn(int $id): ?int => [11 => 10, 12 => 11][$id] ?? null);
    }

    private function user(int $uid, int ...$groups): \XoopsUser
    {
        $user = new \XoopsUser($uid);
        $user->setGroups($groups);

        return $user;
    }

    public function testModuleLevelGroupGrant(): void
    {
        $this->groups->grant(7, 'conduit_publish', 1, 2);

        self::assertTrue($this->service->isAllowed(7, 'conduit_publish', $this->user(42, 2)));
        self::assertFalse($this->service->isAllowed(7, 'conduit_publish', $this->user(42, 4)));
        self::assertFalse($this->service->isAllowed(8, 'conduit_publish', $this->user(42, 2)), 'other module');
    }

    public function testUserDenyOverridesGroupGrantAndUserGrantAddsBeyondGroups(): void
    {
        $this->groups->grant(7, 'conduit_publish', 1, 2);
        $this->assignments->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'conduit_publish', PermissionDecision::Deny),
            new PermissionAssignment(PermissionSubjectType::User, 43, 'conduit_operations'),
        ]);

        self::assertFalse($this->service->isAllowed(7, 'conduit_publish', $this->user(42, 2)));
        self::assertTrue($this->service->isAllowed(7, 'conduit_operations', $this->user(43, 4)));
    }

    public function testAnonymousUsesTheAnonymousGroup(): void
    {
        $this->groups->grant(7, 'conduit_view', 1, 3);

        self::assertTrue($this->service->isAllowed(7, 'conduit_view'));
        self::assertFalse($this->service->isAllowed(7, 'conduit_publish'));
    }

    public function testModuleAdminIsAlwaysAllowed(): void
    {
        self::assertTrue($this->service->isAllowed(7, 'anything', $this->user(1, 1)));
        self::assertSame([5, 6], $this->service->allowedItemIds(7, 'anything', $this->user(1, 1), [5, 6]));
    }

    public function testWithoutAScopeAnItemUsesExactlyItsOwnRows(): void
    {
        $this->groups->grant(7, 'view', 10, 2);

        self::assertTrue($this->service->isAllowed(7, 'view', $this->user(42, 2), 10));
        self::assertFalse($this->service->isAllowed(7, 'view', $this->user(42, 2), 11));
    }

    public function testItemsInheritFromTheNearestAncestorWithOwnRightsElseTheDefaults(): void
    {
        $this->groups->grant(7, 'view', PermissionScope::DEFAULT_ITEM_ID, 3);
        $this->groups->grant(7, 'view', 10, 2);
        $this->scopes->setOwnRights(7, $this->categories, 10, true);

        $member = $this->user(42, 2);
        self::assertTrue($this->service->isAllowed(7, 'view', $member, 12, $this->categories), '12 -> 11 -> 10');
        self::assertFalse($this->service->isAllowed(7, 'view', $member, 20, $this->categories), '20 uses the defaults');
        self::assertTrue($this->service->isAllowed(7, 'view', null, 20, $this->categories));
        self::assertFalse($this->service->isAllowed(7, 'view', null, 12, $this->categories));
    }

    public function testOwnRightsWithNobodyGrantedDoNotFallBackToTheParent(): void
    {
        $this->groups->grant(7, 'view', 10, 2);
        $this->scopes->setOwnRights(7, $this->categories, 10, true);
        $this->scopes->setOwnRights(7, $this->categories, 11, true);

        self::assertFalse($this->service->isAllowed(7, 'view', $this->user(42, 2), 12, $this->categories));
    }

    public function testUserRowsFollowInheritance(): void
    {
        $this->groups->grant(7, 'view', 10, 2);
        $this->scopes->setOwnRights(7, $this->categories, 10, true);
        $this->assignments->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'view', PermissionDecision::Deny, 10),
        ], null, '', 10);

        self::assertFalse($this->service->isAllowed(7, 'view', $this->user(42, 2), 12, $this->categories));
        self::assertTrue($this->service->isAllowed(7, 'view', $this->user(43, 2), 12, $this->categories));
    }

    public function testAllowedItemIdsFiltersAListWithOneReadPerCapability(): void
    {
        $this->groups->grant(7, 'view', 10, 2);
        $this->scopes->setOwnRights(7, $this->categories, 10, true);

        $allowed = $this->service->allowedItemIds(7, 'view', $this->user(42, 2), [20, 12, 10, 11], $this->categories);
        $this->service->isAllowed(7, 'view', $this->user(42, 2), 11, $this->categories);

        self::assertSame([12, 10, 11], $allowed);
        self::assertSame(1, $this->groups->reads);
    }

    public function testParentCyclesTerminate(): void
    {
        $loop = new PermissionScope('category', static fn(int $id): ?int => $id === 1 ? 2 : 1);

        self::assertSame([1, 2], $loop->path(1));
        self::assertFalse($this->service->isAllowed(7, 'view', $this->user(42, 2), 1, $loop));
    }
}
