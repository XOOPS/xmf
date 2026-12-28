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

namespace Xmf\Presentation;

use Xmf\Enum\SortOrder;
use Xmf\Request;

/**
 * URL-state → query bridge for a {@see DataTable}.
 *
 * Reads sort / order / page / per-page / filters from the request (via
 * {@see Request}, source-pinned to GET — never a raw superglobal) and turns
 * them into a `CriteriaCompo` for the handler/repository.
 *
 * @tier extended  @source SmartObject
 */
final readonly class TableStateManager
{
    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(
        public string $sortField,
        public SortOrder $sortOrder,
        public int $currentPage,
        public int $perPage,
        public array $filters,
    ) {
    }

    /**
     * @param array<string, mixed> $defaults
     */
    public static function fromRequest(array $defaults = []): self
    {
        $defaultSort = (string) ($defaults['sort'] ?? 'id');
        $sortField = Request::getString('sort', $defaultSort, 'get');
        if (1 !== preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)?$/D', $sortField)) {
            $sortField = $defaultSort; // the value goes into ORDER BY: only the name of a column
        }
        $orderRaw = strtoupper(Request::getString('order', (string) ($defaults['order'] ?? 'ASC'), 'get'));
        $sortOrder = SortOrder::tryFrom($orderRaw) ?? SortOrder::Asc;
        $currentPage = max(1, Request::getInt('page', (int) ($defaults['page'] ?? 1), 'get'));
        $perPage = max(1, Request::getInt('per_page', (int) ($defaults['per_page'] ?? 20), 'get'));

        /** @var array<string, mixed> $filters */
        $filters = Request::getArray('filters', (array) ($defaults['filters'] ?? []), 'get');

        return new self($sortField, $sortOrder, $currentPage, $perPage, $filters);
    }

    public function toCriteria(): \CriteriaCompo
    {
        $criteria = new \CriteriaCompo();
        $criteria->setSort($this->sortField);
        $criteria->setOrder($this->sortOrder->value);
        $criteria->setLimit($this->perPage);
        $criteria->setStart(($this->currentPage - 1) * $this->perPage);

        return $criteria;
    }
}
