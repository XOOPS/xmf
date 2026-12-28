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
 * Request-scoped tenant context.
 *
 * Holds the current tenant for the request lifecycle. Created once at the
 * start of a request (typically in middleware or bootstrap) and passed via
 * dependency injection to repositories and services that need tenant scoping.
 *
 * Usage:
 *   $context = TenantContext::forTenant(TenantId::fromInt(42));
 *   $currentId = $context->current(); // TenantId(42)
 *
 *   // Temporarily switch tenant:
 *   $context->runAs(TenantId::fromInt(99), function() use ($repo) {
 *       // Inside here, current() returns 99
 *   });
 *
 * @tier extended
 */
final class TenantContext
{
    private ?TenantId $currentTenant = null;

    private bool $multiTenant;

    private function __construct(bool $multiTenant)
    {
        $this->multiTenant = $multiTenant;
    }

    /**
     * Create a multi-tenant context initialized with the given tenant.
     */
    public static function forTenant(TenantId $tenant): self
    {
        $ctx = new self(true);
        $ctx->currentTenant = $tenant;

        return $ctx;
    }

    /**
     * Create a single-tenant context (multi-tenancy disabled).
     *
     * Calling current() on a single-tenant context throws TenantNotSetException
     * since no tenant has been set. Use currentOrNull() for safe access.
     */
    public static function singleTenant(): self
    {
        return new self(false);
    }

    /**
     * Get the current tenant ID.
     *
     * @throws TenantNotSetException if no tenant has been set
     */
    public function current(): TenantId
    {
        if ($this->currentTenant === null) {
            throw new TenantNotSetException();
        }

        return $this->currentTenant;
    }

    /**
     * Get the current tenant ID, or null if not set.
     */
    public function currentOrNull(): ?TenantId
    {
        return $this->currentTenant;
    }

    /**
     * Whether this context operates in multi-tenant mode.
     */
    public function isMultiTenant(): bool
    {
        return $this->multiTenant;
    }

    /**
     * Run a callback under a different tenant, then restore the previous tenant.
     *
     * The previous tenant is restored even if the callback throws an exception.
     */
    public function runAs(TenantId $tenant, callable $callback): mixed
    {
        $previous = $this->currentTenant;
        $this->currentTenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->currentTenant = $previous;
        }
    }
}
