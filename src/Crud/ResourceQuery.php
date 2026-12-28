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
 * Immutable query parameters for resource listing.
 *
 * Encapsulates pagination, sorting, and filtering. Can be constructed
 * directly or from a request array via the static factory.
 *
 * Usage:
 *   $query = new ResourceQuery(page: 2, perPage: 10, sortField: 'title', sortDirection: 'ASC');
 *   $query = ResourceQuery::fromRequest($_GET, $definition);
 */
final readonly class ResourceQuery
{
    /**
     * @param int<1, max> $page Current page (1-based)
     * @param int<1, max> $perPage Items per page
     * @param string $sortField Field to sort by
     * @param string $sortDirection 'ASC' or 'DESC'
     * @param array<string, scalar|null> $filters Key-value filters
     */
    public function __construct(
        public int $page = 1,
        public int $perPage = 25,
        public string $sortField = 'id',
        public string $sortDirection = 'DESC',
        public array $filters = [],
    ) {
    }

    /**
     * Create from a raw request array, normalizing via the definition.
     *
     * @param array<string, mixed> $request
     */
    public static function fromRequest(array $request, ResourceDefinition $definition): self
    {
        $rawPage = $request['page'] ?? null;
        $page = is_numeric($rawPage) ? (int) $rawPage : null;
        $rawPerPage = $request['per_page'] ?? null;
        $perPage = is_numeric($rawPerPage) ? (int) $rawPerPage : null;
        $sortField = isset($request['sort']) && is_string($request['sort']) ? $request['sort'] : null;
        $direction = isset($request['direction']) && is_string($request['direction'])
            ? $request['direction']
            : null;

        $filters = [];
        if (isset($request['filters']) && is_array($request['filters'])) {
            foreach ($request['filters'] as $key => $value) {
                if (is_string($key) && (is_scalar($value) || $value === null)) {
                    $filters[$key] = $value;
                }
            }
        }

        return new self(
            page: $definition->normalizePage($page),
            perPage: $definition->normalizePerPage($perPage),
            sortField: $definition->normalizeSortField($sortField),
            sortDirection: $definition->normalizeSortDirection($direction),
            filters: $filters,
        );
    }

    /**
     * SQL OFFSET for the current page.
     */
    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }
}
