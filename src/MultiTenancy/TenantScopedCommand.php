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
 * Marker interface for commands that target a specific tenant.
 *
 * Any command object implementing this interface declares that it operates
 * within a specific tenant scope. TenantMiddleware validates that the
 * command's tenant matches the current TenantContext.
 *
 * @tier extended
 */
interface TenantScopedCommand
{
    public function getTenantId(): TenantId;
}
