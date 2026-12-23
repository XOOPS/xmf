<?php

declare(strict_types=1);

namespace Xmf\Permissions;

final readonly class PermissionMatrixFactory
{
    /**
     * @param list<CapabilityDefinition> $capabilities
     * @param array<int, string> $groupLabels
     * @param array<string, list<int>|array<int|string, mixed>> $selections
     * @param list<int> $lockedGroupIds
     */
    public function groupMatrix(
        array $capabilities,
        array $groupLabels,
        array $selections,
        array $lockedGroupIds = [],
    ): PermissionMatrix {
        $lockedLookup = array_fill_keys(array_map('intval', $lockedGroupIds), true);
        $subjects = [];
        foreach ($groupLabels as $groupId => $label) {
            $groupId = (int) $groupId;
            if ($groupId <= 0) {
                continue;
            }

            $subjects[] = new PermissionSubject(
                PermissionSubjectType::Group,
                $groupId,
                $label,
                isset($lockedLookup[$groupId]),
            );
        }

        $assignments = [];
        foreach ($selections as $capability => $subjectIds) {
            foreach ($subjectIds as $subjectId) {
                $subjectId = (int) $subjectId;
                if ($subjectId <= 0) {
                    continue;
                }

                $assignments[] = new PermissionAssignment(
                    PermissionSubjectType::Group,
                    $subjectId,
                    (string) $capability,
                );
            }
        }

        return new PermissionMatrix($capabilities, $subjects, $assignments);
    }

    /**
     * @param list<CapabilityDefinition> $capabilities
     * @param array<int, string> $userLabels
     * @param list<PermissionAssignment> $assignments
     */
    public function userMatrix(
        array $capabilities,
        array $userLabels,
        array $assignments = [],
        int $blankRows = 5,
    ): PermissionMatrix {
        foreach ($assignments as $assignment) {
            if ($assignment->subjectType === PermissionSubjectType::User && $assignment->subjectId > 0) {
                $userLabels[$assignment->subjectId] ??= (string) $assignment->subjectId;
            }
        }

        ksort($userLabels);

        $subjects = [];
        foreach ($userLabels as $userId => $label) {
            $userId = (int) $userId;
            if ($userId <= 0) {
                continue;
            }

            $subjects[] = new PermissionSubject(
                PermissionSubjectType::User,
                $userId,
                $label,
            );
        }

        for ($row = 1; $row <= max(0, $blankRows); $row++) {
            $subjects[] = new PermissionSubject(
                PermissionSubjectType::User,
                -$row,
                '',
            );
        }

        return new PermissionMatrix($capabilities, $subjects, $assignments);
    }
}
