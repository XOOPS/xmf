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
 * Permissive resource policy that allows all operations.
 *
 * Use as the default for admin CRUD pages where the admin check
 * is already handled by the XOOPS admin framework.
 */
final class AllowAllResourcePolicy implements ResourcePolicy
{
    public function canList(array $context): bool
    {
        return true;
    }

    public function canView(int|string $id, array $context): bool
    {
        return true;
    }

    public function canCreate(array $data, array $context): bool
    {
        return true;
    }

    public function canUpdate(int|string $id, array $data, array $context): bool
    {
        return true;
    }

    public function canDelete(int|string $id, array $context): bool
    {
        return true;
    }
}
