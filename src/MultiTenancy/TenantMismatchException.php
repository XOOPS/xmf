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
 * Thrown when a tenant-scoped command targets a different tenant
 * than the current TenantContext.
 *
 * @tier extended
 */
final class TenantMismatchException extends \RuntimeException
{
    public static function create(TenantId $expected, TenantId $actual): self
    {
        return new self(sprintf(
            'Tenant mismatch: context has tenant %d but command targets tenant %d',
            $expected->value,
            $actual->value,
        ));
    }
}
