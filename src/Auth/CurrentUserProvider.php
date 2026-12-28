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

namespace Xmf\Auth;

/**
 * Abstracts the current XOOPS user from global state.
 *
 * Register once in the composition root (module boot method), inject
 * into repositories and middleware. This is the only place the legacy
 * $GLOBALS['xoopsUser'] should be touched.
 *
 * @tier extended
 */
final class CurrentUserProvider
{
    private readonly ?object $xoopsUser;

    /**
     * @param mixed $xoopsUser Accepts anything XOOPS may place in
     *   $GLOBALS['xoopsUser']: a XoopsUser object when logged in, or the legacy
     *   empty string '' (and historically false/null) for a guest. Any
     *   non-object is normalized to null (anonymous) so this abstraction never
     *   fatals on the guest sentinel it exists to wrap.
     */
    public function __construct(mixed $xoopsUser = null)
    {
        $this->xoopsUser = is_object($xoopsUser) ? $xoopsUser : null;
    }

    /**
     * Authenticated user ID, or 0 for anonymous.
     */
    public function getId(): int
    {
        return is_object($this->xoopsUser)
            ? (int) $this->xoopsUser->getVar('uid')
            : 0;
    }

    /**
     * Client IP address.
     */
    public function getIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    /**
     * The underlying XOOPS user object, or null for anonymous.
     */
    public function getUser(): ?object
    {
        return $this->xoopsUser;
    }

    /**
     * Whether a user is logged in.
     */
    public function isLoggedIn(): bool
    {
        return $this->getId() > 0;
    }

    /**
     * Whether the current user is an admin of the given module.
     */
    public function isAdmin(int $moduleId = 0): bool
    {
        if (!is_object($this->xoopsUser)) {
            return false;
        }
        if ($moduleId > 0 && method_exists($this->xoopsUser, 'isAdmin')) {
            return (bool) $this->xoopsUser->isAdmin($moduleId);
        }
        return in_array(XOOPS_GROUP_ADMIN, $this->getGroups(), true);
    }

    /**
     * Group IDs the user belongs to.
     *
     * @return list<int>
     */
    public function getGroups(): array
    {
        if (!is_object($this->xoopsUser)) {
            return defined('XOOPS_GROUP_ANONYMOUS') ? [XOOPS_GROUP_ANONYMOUS] : [3];
        }
        return $this->xoopsUser->getGroups();
    }

    /**
     * Username, or empty string for anonymous.
     */
    public function getUsername(): string
    {
        return is_object($this->xoopsUser)
            ? (string) $this->xoopsUser->getVar('uname')
            : '';
    }

    /**
     * Email, or empty string for anonymous.
     */
    public function getEmail(): string
    {
        return is_object($this->xoopsUser)
            ? (string) $this->xoopsUser->getVar('email')
            : '';
    }
}
