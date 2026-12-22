<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\CapabilityDefinition;
use Xmf\Permissions\PermissionAssignment;
use Xmf\Permissions\PermissionDecision;
use Xmf\Permissions\PermissionMatrixFactory;
use Xmf\Permissions\PermissionSubjectType;

final class PermissionMatrixFactoryTest extends TestCase
{
    public function testGroupMatrixBuildsLockedSubjectsAndSelectedAssignments(): void
    {
        $factory = new PermissionMatrixFactory();

        $matrix = $factory->groupMatrix(
            [
                new CapabilityDefinition('view', 'View'),
                new CapabilityDefinition('publish', 'Publish'),
            ],
            [
                1 => 'Webmasters',
                2 => 'Registered Users',
            ],
            [
                'view' => [2],
                'publish' => [],
            ],
            [1],
        );

        self::assertCount(2, $matrix->subjects);
        self::assertTrue($matrix->subjects[0]->locked);
        self::assertSame('Webmasters', $matrix->subjects[0]->label);
        self::assertTrue($matrix->isGranted($matrix->subjects[0], $matrix->capabilities[1]));
        self::assertTrue($matrix->isGranted($matrix->subjects[1], $matrix->capabilities[0]));
        self::assertFalse($matrix->isGranted($matrix->subjects[1], $matrix->capabilities[1]));
    }

    public function testUserMatrixBuildsKnownUsersBlankRowsAndPreservesDenials(): void
    {
        $factory = new PermissionMatrixFactory();
        $deny = new PermissionAssignment(
            PermissionSubjectType::User,
            42,
            'publish',
            PermissionDecision::Deny,
        );

        $matrix = $factory->userMatrix(
            [
                new CapabilityDefinition('publish', 'Publish'),
            ],
            [
                42 => 'editor',
            ],
            [$deny],
            2,
        );

        self::assertCount(3, $matrix->subjects);
        self::assertSame(42, $matrix->subjects[0]->id);
        self::assertSame('editor', $matrix->subjects[0]->label);
        self::assertSame(-1, $matrix->subjects[1]->id);
        self::assertSame(-2, $matrix->subjects[2]->id);
        self::assertTrue($matrix->isDenied($matrix->subjects[0], $matrix->capabilities[0]));
    }
}
