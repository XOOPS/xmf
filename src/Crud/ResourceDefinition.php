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

namespace Xmf\Crud;

/**
 * Declarative configuration for a CRUD resource.
 *
 * Defines the conventions for a single entity type: table name, primary key,
 * sort fields, pagination defaults. Used by ResourceService and ResourceController
 * to eliminate per-resource boilerplate.
 *
 * Usage:
 *   $definition = new ResourceDefinition(
 *       resourceName: 'post',
 *       tableName: 'xmfblog_posts',
 *       idField: 'post_id',
 *       allowedSortFields: ['post_id', 'title', 'date_created'],
 *       defaultSortField: 'date_created',
 *       defaultSortDirection: 'DESC',
 *   );
 */
final readonly class ResourceDefinition
{
    /**
     * @param string $resourceName Human identifier (e.g., 'post', 'category')
     * @param string $tableName Database table name
     * @param string $idField Primary key field name
     * @param list<string> $allowedSortFields Fields that may be sorted
     * @param string $defaultSortField Default sort field
     * @param string $defaultSortDirection Default direction: 'ASC' or 'DESC'
     * @param int<1, max> $defaultPerPage Default items per page
     * @param int<1, max> $maxPerPage Maximum items per page
     */
    public function __construct(
        public string $resourceName,
        public string $tableName,
        public string $idField = 'id',
        public array $allowedSortFields = [],
        public string $defaultSortField = 'id',
        public string $defaultSortDirection = 'DESC',
        public int $defaultPerPage = 25,
        public int $maxPerPage = 100,
    ) {
    }

    /**
     * Validate and normalize a sort field, falling back to default.
     */
    public function normalizeSortField(?string $field): string
    {
        if ($field === null || $field === '' || !in_array($field, $this->allowedSortFields, true)) {
            return $this->defaultSortField;
        }

        return $field;
    }

    /**
     * Validate and normalize sort direction.
     */
    public function normalizeSortDirection(?string $direction): string
    {
        if ($direction === null) {
            return $this->defaultSortDirection;
        }

        $upper = strtoupper(trim($direction));

        return $upper === 'ASC' || $upper === 'DESC' ? $upper : $this->defaultSortDirection;
    }

    /**
     * Clamp per-page between 1 and maxPerPage.
     *
     * @return int<1, max>
     */
    public function normalizePerPage(?int $perPage): int
    {
        if ($perPage === null || $perPage < 1) {
            return $this->defaultPerPage;
        }

        return min($perPage, $this->maxPerPage);
    }

    /**
     * Ensure page is at least 1.
     *
     * @return int<1, max>
     */
    public function normalizePage(?int $page): int
    {
        return max(1, $page ?? 1);
    }
}
