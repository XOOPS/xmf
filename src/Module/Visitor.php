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

namespace Xmf\Module;

use Xmf\Permissions\CapabilityPermissionService;

/**
 * The person who looks at the page: a member or a guest.
 *
 *     $visitor = Visitor::current();
 *     if ($visitor->isMember()) { ... }
 *     if ($visitor->may('toolshed_lend')) { ... }
 *
 * There is always a visitor, so nobody has to ask whether $xoopsUser is an object.
 *
 * @category  Xmf\Module\Visitor
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class Visitor
{
    private ?CapabilityPermissionService $permissions;

    /**
     * @param \XoopsUser|null                  $account     null for a guest
     * @param CapabilityPermissionService|null $permissions null for the rights of the site
     */
    public function __construct(private readonly ?\XoopsUser $account, ?CapabilityPermissionService $permissions = null)
    {
        $this->permissions = $permissions;
    }

    /** The visitor of this page. */
    public static function current(): self
    {
        // For a guest, the core has an empty text here.
        $account = $GLOBALS['xoopsUser'] ?? null;

        return new self($account instanceof \XoopsUser ? $account : null);
    }

    /** false for a guest */
    public function isMember(): bool
    {
        return $this->account !== null;
    }

    /** 0 for a guest */
    public function id(): int
    {
        /** @var int|string|null $id */
        $id = $this->account?->getVar('uid', 'n');

        return (int) $id;
    }

    /** As plain text: escape it in the template. Empty for a guest. */
    public function name(): string
    {
        /** @var string|null $name */
        $name = $this->account?->getVar('uname', 'n');

        return (string) $name;
    }

    /** Empty for a guest. */
    public function email(): string
    {
        /** @var string|null $email */
        $email = $this->account?->getVar('email', 'n');

        return (string) $email;
    }

    /** For the parts of the core that want a XoopsUser. null for a guest. */
    public function account(): ?\XoopsUser
    {
        return $this->account;
    }

    /** @return list<int> */
    public function groups(): array
    {
        /** @var array<int|string> $groups */
        $groups = $this->account?->getGroups() ?? [XOOPS_GROUP_ANONYMOUS];

        return array_map(intval(...), array_values($groups));
    }

    /** @param string|int $module its folder or its number, empty for the module of this page */
    public function isAdmin(string|int $module = ''): bool
    {
        $id = $this->moduleId($module);

        return $id > 0 && (bool) $this->account?->isAdmin($id);
    }

    /**
     * Has this visitor the right, through a group or personally? Administrators of the module have all rights.
     * An item below 1 does not exist, so nobody has a right on it.
     *
     * @param string     $right  name of the right in the permissions of the module
     * @param int        $item   for a right on single entries, such as a category
     * @param string|int $module its folder or its number, empty for the module of this page
     */
    public function may(string $right, int $item = 1, string|int $module = ''): bool
    {
        if ($item < 1) {
            // A number that is missing in a request must not open a door.
            return false;
        }
        $this->permissions ??= CapabilityPermissionService::fromXoops();

        return $this->permissions->isAllowed($this->moduleId($module), $right, $this->account, $item);
    }

    /** 0 when there is no such module */
    private function moduleId(string|int $module): int
    {
        if (is_int($module) || ctype_digit($module)) {
            return (int) $module; // the core often gives a number as text
        }
        if ($module === '') {
            $object = $GLOBALS['xoopsModule'] ?? null;
        } else {
            /** @var \XoopsModuleHandler $modules */
            $modules = xoops_getHandler('module');
            $object  = $modules->getByDirname($module);
        }
        if (!$object instanceof \XoopsModule) {
            return 0;
        }
        /** @var int|string $id */
        $id = $object->getVar('mid', 'n');

        return (int) $id;
    }
}
