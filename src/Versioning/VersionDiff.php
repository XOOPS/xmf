<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Versioning;

/**
 * Immutable value object representing the differences between two version snapshots.
 *
 * Each change entry contains the field name, old value, and new value.
 * Only fields that differ between the two snapshots are included.
 *
 * @tier     infrastructure
 * @requires PHP 8.2+
 */
final readonly class VersionDiff implements \JsonSerializable
{
    /**
     * @param int                                              $fromVersion Version number of the base snapshot
     * @param int                                              $toVersion   Version number of the compared snapshot
     * @param array<string, array{old: mixed, new: mixed}>     $changes     Field-level changes
     */
    public function __construct(
        public int $fromVersion,
        public int $toVersion,
        public array $changes,
    ) {
    }

    /**
     * Build a diff from two snapshots by comparing their data arrays.
     */
    public static function fromSnapshots(VersionSnapshot $from, VersionSnapshot $to): self
    {
        $changes = [];
        $allKeys = array_unique(array_merge(
            array_keys($from->data),
            array_keys($to->data),
        ));

        foreach ($allKeys as $field) {
            $oldVal = $from->data[$field] ?? null;
            $newVal = $to->data[$field] ?? null;

            if ($oldVal !== $newVal) {
                $changes[$field] = ['old' => $oldVal, 'new' => $newVal];
            }
        }

        return new self(
            fromVersion: $from->versionNumber,
            toVersion: $to->versionNumber,
            changes: $changes,
        );
    }

    /**
     * @return array{from_version: int, to_version: int, changes: array<string, array{old: mixed, new: mixed}>}
     */
    public function jsonSerialize(): array
    {
        return [
            'from_version' => $this->fromVersion,
            'to_version' => $this->toVersion,
            'changes' => $this->changes,
        ];
    }

    public function hasChanges(): bool
    {
        return $this->changes !== [];
    }

    /**
     * @return string[]
     */
    public function changedFields(): array
    {
        return array_keys($this->changes);
    }
}
