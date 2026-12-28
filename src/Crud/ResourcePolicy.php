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
 * Authorization contract for CRUD operations.
 *
 * Each method receives a context array (typically containing user info,
 * module permissions, etc.) to make authorization decisions without
 * tight-coupling to XoopsUser or any specific user class.
 *
 * Usage:
 *   class PostPolicy implements ResourcePolicy {
 *       public function canList(array $context): bool {
 *           return isset($context['user']);
 *       }
 *       public function canCreate(array $data, array $context): bool {
 *           return ($context['user'] ?? null)?->isAdmin() === true;
 *       }
 *       // ...
 *   }
 */
interface ResourcePolicy
{
    /**
     * Can the current user list resources?
     *
     * @param array<string, mixed> $context
     */
    public function canList(array $context): bool;

    /**
     * Can the current user view a specific resource?
     *
     * @param array<string, mixed> $context
     */
    public function canView(int|string $id, array $context): bool;

    /**
     * Can the current user create a resource with the given data?
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $context
     */
    public function canCreate(array $data, array $context): bool;

    /**
     * Can the current user update a specific resource?
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $context
     */
    public function canUpdate(int|string $id, array $data, array $context): bool;

    /**
     * Can the current user delete a specific resource?
     *
     * @param array<string, mixed> $context
     */
    public function canDelete(int|string $id, array $context): bool;
}
