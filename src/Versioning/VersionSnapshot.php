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
 * Immutable value object representing a stored version snapshot.
 *
 * Each snapshot captures the field values of a Data Object at a point in time.
 * Snapshots are stored as JSON in the xmf_versions table and can be compared
 * via VersionDiff or restored onto an entity via VersionManager::restore().
 *
 * @tier     infrastructure
 * @requires PHP 8.2+
 */
final readonly class VersionSnapshot implements \JsonSerializable
{
    /**
     * @param int                  $id            Row ID from xmf_versions table (0 for unsaved)
     * @param string               $entityType    Entity class or type identifier
     * @param int                  $entityId      Entity primary key
     * @param int                  $versionNumber Sequential version number for this entity
     * @param string               $label         Human-readable version label
     * @param array<string, mixed> $data          Field name → value map at snapshot time
     * @param int                  $createdBy     User ID who created this version
     * @param int                  $createdAt     Unix timestamp of version creation
     */
    public function __construct(
        public int $id,
        public string $entityType,
        public int $entityId,
        public int $versionNumber,
        public string $label,
        public array $data,
        public int $createdBy,
        public int $createdAt,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'entityType' => $this->entityType,
            'entityId' => $this->entityId,
            'versionNumber' => $this->versionNumber,
            'label' => $this->label,
            'data' => $this->data,
            'createdBy' => $this->createdBy,
            'createdAt' => $this->createdAt,
        ];
    }
}
