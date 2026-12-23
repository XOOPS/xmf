<?php

declare(strict_types=1);

namespace Xmf\Permissions;

final readonly class PermissionMatrix
{
    /**
     * @param list<CapabilityDefinition> $capabilities
     * @param list<PermissionSubject> $subjects
     * @param list<PermissionAssignment> $assignments
     */
    public function __construct(
        public array $capabilities,
        public array $subjects,
        public array $assignments = [],
    ) {
    }

    public function isGranted(PermissionSubject $subject, CapabilityDefinition $capability): bool
    {
        foreach ($this->assignments as $assignment) {
            if (
                $assignment->subjectType === $subject->type
                && $assignment->subjectId === $subject->id
                && $assignment->capability === $capability->name
                && $assignment->decision === PermissionDecision::Grant
            ) {
                return true;
            }
        }

        return $subject->locked;
    }

    public function isDenied(PermissionSubject $subject, CapabilityDefinition $capability): bool
    {
        foreach ($this->assignments as $assignment) {
            if (
                $assignment->subjectType === $subject->type
                && $assignment->subjectId === $subject->id
                && $assignment->capability === $capability->name
                && $assignment->decision === PermissionDecision::Deny
            ) {
                return true;
            }
        }

        return false;
    }
}
