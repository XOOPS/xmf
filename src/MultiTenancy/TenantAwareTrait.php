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

namespace Xmf\MultiTenancy;

/**
 * Trait for repositories and handlers that need tenant scoping.
 *
 * Provides helpers to generate WHERE clause fragments and column data
 * for tenant-filtered queries and inserts.
 *
 * Usage in a repository or handler:
 *   class ArticleRepository {
 *       use TenantAwareTrait;
 *
 *       public function findAll(): array {
 *           $sql = "SELECT * FROM articles WHERE " . $this->tenantWhereClause();
 *           // ...
 *       }
 *   }
 *
 * @tier extended
 */
trait TenantAwareTrait
{
    private ?TenantContext $tenantContext = null;

    private string $tenantColumn = 'tenant_id';

    /**
     * Set the tenant context and optionally the tenant column name.
     */
    public function setTenantContext(TenantContext $context, string $column = 'tenant_id'): void
    {
        $this->tenantContext = $context;
        $this->tenantColumn = $column;
    }

    /**
     * Get the current tenant ID, or null if no context is set.
     */
    protected function currentTenantId(): ?TenantId
    {
        return $this->tenantContext?->currentOrNull();
    }

    /**
     * Whether this instance is operating in multi-tenant mode.
     */
    protected function isMultiTenant(): bool
    {
        return $this->tenantContext !== null && $this->tenantContext->isMultiTenant();
    }

    /**
     * Generate a WHERE clause fragment for tenant filtering.
     *
     * Returns "1=1" (always true) when no tenant context is active,
     * allowing queries to work transparently in single-tenant mode.
     *
     * @return string SQL WHERE fragment, e.g. "`tenant_id` = 42"
     */
    protected function tenantWhereClause(): string
    {
        $tid = $this->currentTenantId();

        if ($tid === null) {
            return '1=1';
        }

        return sprintf('`%s` = %d', $this->tenantColumn, $tid->value);
    }

    /**
     * Get tenant column data for INSERT operations.
     *
     * Returns an empty array when no tenant context is active,
     * allowing inserts to work transparently in single-tenant mode.
     *
     * @return array<string, int> e.g. ['tenant_id' => 42]
     */
    protected function tenantData(): array
    {
        $tid = $this->currentTenantId();

        if ($tid === null) {
            return [];
        }

        return [$this->tenantColumn => $tid->value];
    }
}
