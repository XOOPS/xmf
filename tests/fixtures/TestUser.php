<?php
declare(strict_types=1);

namespace Xmf\Test\Fixtures;

/**
 * Lightweight user fixture for permission and auth-related tests.
 *
 * Extends the behavioral XoopsUser stub with convenient factories
 * for common test scenarios (admin, regular user, anonymous).
 *
 * @tier core
 * @source XOOPS core (XoopsUser), simplified
 */
class TestUser extends \XoopsUser
{
    /**
     * Factory: create an admin user.
     */
    public static function makeAdmin(int $uid = 1): self
    {
        $user = new self($uid);
        $user->setVar('uname', 'admin');
        $user->setVar('email', 'admin@example.com');
        $user->setVar('level', 1);
        $user->setGroups([1, 2, 3]); // webmasters(1) + registered(2) + anonymous(3)
        $user->unsetNew();
        return $user;
    }

    /**
     * Factory: create a regular registered user.
     */
    public static function makeUser(int $uid = 2, string $uname = 'testuser'): self
    {
        $user = new self($uid);
        $user->setVar('uname', $uname);
        $user->setVar('email', "{$uname}@example.com");
        $user->setVar('level', 1);
        $user->setGroups([2, 3]); // registered(2) + anonymous(3)
        $user->unsetNew();
        return $user;
    }

    /**
     * Factory: create an anonymous/guest user.
     */
    public static function makeAnonymous(): self
    {
        $user = new self(0);
        $user->setVar('uname', 'anonymous');
        $user->setVar('email', '');
        $user->setVar('level', 0);
        $user->setGroups([3]); // anonymous(3) only
        $user->unsetNew();
        return $user;
    }

    /**
     * Factory: create a moderator user (member of a specific group).
     */
    public static function makeModerator(int $uid = 3, int $groupId = 4): self
    {
        $user = new self($uid);
        $user->setVar('uname', 'moderator');
        $user->setVar('email', 'moderator@example.com');
        $user->setVar('level', 1);
        $user->setGroups([2, 3, $groupId]); // registered + anonymous + moderator group
        $user->unsetNew();
        return $user;
    }
}
