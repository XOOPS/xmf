<?php

declare(strict_types=1);

namespace Xmf\Permissions;

final class PermissionMatrixSubmissionNormalizer
{
    /**
     * @param list<string> $capabilityNames
     * @param array<string, list<int>|array<int|string, mixed>> $submittedGrants
     * @param array<int|string, array<string, mixed>> $submittedLookups
     * @param array<string, list<int>|array<int|string, mixed>> $submittedDenials
     * @param callable(string, array<string, mixed>): int $subjectResolver
     * @return list<PermissionAssignment>
     */
    public function normalizeUserAssignments(
        array $capabilityNames,
        array $submittedGrants,
        array $submittedLookups,
        array $submittedDenials,
        callable $subjectResolver,
        int $itemId = PermissionScope::MODULE_ITEM_ID,
    ): array {
        return $this->normalize(
            PermissionSubjectType::User,
            $capabilityNames,
            $submittedGrants,
            $submittedLookups,
            $submittedDenials,
            $subjectResolver,
            $itemId,
        );
    }

    /**
     * @param list<string> $capabilityNames
     * @param array<string, list<int>|array<int|string, mixed>> $submittedGrants
     * @param array<int|string, array<string, mixed>> $submittedLookups
     * @param array<string, list<int>|array<int|string, mixed>> $submittedDenials
     * @param callable(string, array<string, mixed>): int $subjectResolver
     * @return list<PermissionAssignment>
     */
    public function normalize(
        PermissionSubjectType $subjectType,
        array $capabilityNames,
        array $submittedGrants,
        array $submittedLookups,
        array $submittedDenials,
        callable $subjectResolver,
        int $itemId = PermissionScope::MODULE_ITEM_ID,
    ): array {
        $allowedCapabilities = array_fill_keys($capabilityNames, true);
        $rowKeys = array_keys($submittedLookups);
        $rowKeys = array_merge($rowKeys, $this->rowKeysFromSubmission($submittedGrants, $allowedCapabilities));
        $rowKeys = array_merge($rowKeys, $this->rowKeysFromSubmission($submittedDenials, $allowedCapabilities));

        $assignments = [];
        foreach (array_unique(array_map('strval', $rowKeys)) as $rowKey) {
            $grants = $this->capabilitiesForRow($rowKey, $submittedGrants, $allowedCapabilities);
            $denials = $this->capabilitiesForRow($rowKey, $submittedDenials, $allowedCapabilities);
            if ($grants === [] && $denials === []) {
                continue;
            }

            $lookup = $submittedLookups[$rowKey] ?? $submittedLookups[(int) $rowKey] ?? [];
            $subjectId = $subjectResolver($rowKey, is_array($lookup) ? $lookup : []);
            if ($subjectId <= 0) {
                continue;
            }

            foreach (array_keys($denials) as $capability) {
                $assignments[$subjectId . ':' . $capability] = new PermissionAssignment(
                    $subjectType,
                    $subjectId,
                    $capability,
                    PermissionDecision::Deny,
                    $itemId,
                );
            }

            foreach (array_keys($grants) as $capability) {
                if (isset($denials[$capability])) {
                    continue;
                }

                // Two rows can name the same user; a denial from either one wins.
                $assignments[$subjectId . ':' . $capability] ??= new PermissionAssignment(
                    $subjectType,
                    $subjectId,
                    $capability,
                    PermissionDecision::Grant,
                    $itemId,
                );
            }
        }

        return array_values($assignments);
    }

    /**
     * @param array<string, list<int>|array<int|string, mixed>> $submission
     * @param array<string, true> $allowedCapabilities
     * @return list<int|string>
     */
    private function rowKeysFromSubmission(array $submission, array $allowedCapabilities): array
    {
        $rowKeys = [];
        foreach ($submission as $capability => $rowValues) {
            if (!isset($allowedCapabilities[$capability]) || !is_array($rowValues)) {
                continue;
            }

            $rowKeys = array_merge($rowKeys, array_keys($rowValues));
        }

        return $rowKeys;
    }

    /**
     * @param array<string, list<int>|array<int|string, mixed>> $submission
     * @param array<string, true> $allowedCapabilities
     * @return array<string, true>
     */
    private function capabilitiesForRow(string $rowKey, array $submission, array $allowedCapabilities): array
    {
        $capabilities = [];
        foreach ($submission as $capability => $rowValues) {
            if (!isset($allowedCapabilities[$capability]) || !is_array($rowValues)) {
                continue;
            }

            if (self::isTicked($rowValues[$rowKey] ?? $rowValues[(int) $rowKey] ?? '')) {
                $capabilities[$capability] = true;
            }
        }

        return $capabilities;
    }

    /** A ticked box posts a non-empty value; "0" and nested values are no tick. */
    private static function isTicked(mixed $value): bool
    {
        return is_scalar($value) && !in_array((string) $value, ['', '0'], true);
    }
}
