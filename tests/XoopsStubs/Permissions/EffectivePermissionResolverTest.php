<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\CapabilityDefinition;
use Xmf\Permissions\EffectivePermissionResolver;
use Xmf\Permissions\PermissionAssignment;
use Xmf\Permissions\PermissionDecision;
use Xmf\Permissions\PermissionMatrix;
use Xmf\Permissions\PermissionSubject;
use Xmf\Permissions\PermissionSubjectType;

final class EffectivePermissionResolverTest extends TestCase
{
    public function testGroupGrantAtTheSourceItemAllows(): void
    {
        self::assertTrue(EffectivePermissionResolver::isAllowed(42, [2], 'view', 5, [5 => [2]], []));
        self::assertFalse(EffectivePermissionResolver::isAllowed(42, [2], 'view', 6, [5 => [2]], []));
    }

    public function testUserGrantAddsBeyondGroups(): void
    {
        $rows = [new PermissionAssignment(PermissionSubjectType::User, 42, 'publish')];

        self::assertTrue(EffectivePermissionResolver::isAllowed(42, [2], 'publish', 1, [], $rows));
        self::assertFalse(EffectivePermissionResolver::isAllowed(43, [2], 'publish', 1, [], $rows));
    }

    public function testUserDenyBeatsGroupGrantAndUserGrant(): void
    {
        $rows = [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'publish'),
            new PermissionAssignment(PermissionSubjectType::User, 42, 'publish', PermissionDecision::Deny),
        ];

        self::assertFalse(EffectivePermissionResolver::isAllowed(42, [2], 'publish', 1, [1 => [2]], $rows));
        self::assertTrue(EffectivePermissionResolver::isAllowed(43, [2], 'publish', 1, [1 => [2]], $rows));
    }

    public function testUserRowsOfAnotherItemOrCapabilityDoNotApply(): void
    {
        $rows = [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'view', PermissionDecision::Deny, 7),
            new PermissionAssignment(PermissionSubjectType::User, 42, 'edit', PermissionDecision::Grant, 5),
        ];

        self::assertTrue(EffectivePermissionResolver::isAllowed(42, [2], 'view', 5, [5 => [2]], $rows));
        self::assertFalse(EffectivePermissionResolver::isAllowed(42, [3], 'view', 5, [5 => [2]], $rows));
    }

    public function testGroupRowsInTheAssignmentStoreAreIgnored(): void
    {
        $rows = [new PermissionAssignment(PermissionSubjectType::Group, 2, 'view')];

        self::assertFalse(EffectivePermissionResolver::isAllowed(42, [2], 'view', 1, [], $rows));
    }

    public function testAnonymousHasNoUserRows(): void
    {
        $rows = [new PermissionAssignment(PermissionSubjectType::User, 0, 'view')];

        self::assertFalse(EffectivePermissionResolver::isAllowed(0, [3], 'view', 1, [], $rows));
        self::assertTrue(EffectivePermissionResolver::isAllowed(0, [3], 'view', 1, [1 => [3]], $rows));
    }

    public function testMatrixReportsLockedSubjectsAsGranted(): void
    {
        $matrix = new PermissionMatrix(
            [new CapabilityDefinition('view', 'View')],
            [new PermissionSubject(PermissionSubjectType::Group, 1, 'Webmasters', true)],
        );

        self::assertTrue($matrix->isGranted($matrix->subjects[0], $matrix->capabilities[0]));
    }
}
