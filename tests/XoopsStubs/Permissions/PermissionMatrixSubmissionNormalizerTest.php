<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\PermissionDecision;
use Xmf\Permissions\PermissionMatrixSubmissionNormalizer;
use Xmf\Permissions\PermissionSubjectType;

final class PermissionMatrixSubmissionNormalizerTest extends TestCase
{
    public function testNormalizesGrantAndDenyAssignmentsFromMatrixSubmission(): void
    {
        $normalizer = new PermissionMatrixSubmissionNormalizer();

        $assignments = $normalizer->normalizeUserAssignments(
            ['conduit_view', 'conduit_publish'],
            [
                'conduit_view' => ['42' => '1', '-1' => '1'],
                'unknown' => ['42' => '1'],
            ],
            [
                '42' => ['uid' => '42'],
                '-1' => ['uname' => 'alice'],
            ],
            [
                'conduit_publish' => ['42' => '1'],
            ],
            static fn(string $rowKey, array $lookup): int => match ($rowKey) {
                '42' => 42,
                '-1' => $lookup['uname'] === 'alice' ? 84 : 0,
                default => 0,
            },
        );

        self::assertCount(3, $assignments);
        self::assertSame(PermissionSubjectType::User, $assignments[0]->subjectType);
        self::assertSame(42, $assignments[0]->subjectId);
        self::assertSame('conduit_publish', $assignments[0]->capability);
        self::assertSame(PermissionDecision::Deny, $assignments[0]->decision);
        self::assertSame('conduit_view', $assignments[1]->capability);
        self::assertSame(PermissionDecision::Grant, $assignments[1]->decision);
        self::assertSame(84, $assignments[2]->subjectId);
    }

    public function testDenyWinsWhenGrantAndDenyAreSubmittedForSameCell(): void
    {
        $normalizer = new PermissionMatrixSubmissionNormalizer();

        $assignments = $normalizer->normalizeUserAssignments(
            ['conduit_publish'],
            ['conduit_publish' => ['42' => '1']],
            ['42' => ['uid' => '42']],
            ['conduit_publish' => ['42' => '1']],
            static fn(string $rowKey, array $lookup): int => 42,
        );

        self::assertCount(1, $assignments);
        self::assertSame(PermissionDecision::Deny, $assignments[0]->decision);
    }
}
