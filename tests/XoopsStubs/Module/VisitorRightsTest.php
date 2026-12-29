<?php

declare(strict_types=1);

namespace Xmf\Test\Module;

use PHPUnit\Framework\TestCase;
use Xmf\Auth\ModulePermissions;
use Xmf\Module\Visitor;
use Xmf\Permissions\CapabilityAssignmentStore;
use Xmf\Permissions\CapabilityPermissionService;
use Xmf\Permissions\PermissionAssignment;
use Xmf\Permissions\PermissionDecision;
use Xmf\Permissions\PermissionScopeStore;
use Xmf\Permissions\PermissionSubjectType;
use Xmf\Test\Permissions\InMemoryGroupPermissionGateway;

require_once __DIR__ . '/../Permissions/InMemoryGroupPermissionGateway.php';

/** Visitor::may() with the rights of groups and of single members. */
final class VisitorRightsTest extends TestCase
{
    private const NOTES = 7;

    private InMemoryGroupPermissionGateway $groups;
    private CapabilityAssignmentStore $members;
    private CapabilityPermissionService $rights;

    protected function setUp(): void
    {
        $db            = \XoopsSqliteDatabase::create('xoops');
        $this->groups  = new InMemoryGroupPermissionGateway();
        $this->members = new CapabilityAssignmentStore($db);
        $scopes        = new PermissionScopeStore($db);
        self::assertTrue($this->members->ensureSchema() && $scopes->ensureSchema());
        xoops_test_registerHandler('module', new class ($db) extends \XoopsModuleHandler {
            public function get(mixed $id = null, mixed $fields = null): \XoopsModule|false
            {
                $module = new \XoopsModule();
                $module->setVar('mid', $id);

                return in_array($id, [7, 8], true) ? $module : false;
            }

            public function getByDirname(string $dirname): \XoopsModule|false
            {
                return $this->get($dirname === 'notes' ? 7 : 0);
            }
        });
        $this->rights = new CapabilityPermissionService($this->groups, $this->members, $scopes, 3);
    }

    public function testRightsOfTheGroups(): void
    {
        $this->groups->grant(self::NOTES, 'notes_read', 1, 3);
        $this->groups->grant(self::NOTES, 'notes_write', 9, 2);

        self::assertTrue($this->visitor(0)->may('notes_read', 1, self::NOTES));
        self::assertFalse($this->visitor(0)->may('notes_write', 9, self::NOTES));
        self::assertTrue($this->visitor(42, 2)->may('notes_write', 9, self::NOTES));
        self::assertFalse($this->visitor(42, 2)->may('notes_write', 8, self::NOTES));
        self::assertFalse($this->visitor(42, 2)->may('notes_write', 9, self::NOTES + 1));
    }

    public function testNobodyHasARightOnItemZero(): void
    {
        $this->groups->grant(self::NOTES, 'notes_write', 9, 2);

        self::assertFalse($this->visitor(42, 2)->may('notes_write', 0, self::NOTES));
        self::assertFalse($this->visitor(1, 1)->may('notes_write', 0, self::NOTES));
    }

    public function testARightCanBeTakenFromOneMember(): void
    {
        $this->groups->grant(self::NOTES, 'notes_write', 1, 2);
        $this->members->replaceAssignments(self::NOTES, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'notes_write', PermissionDecision::Deny),
        ]);

        self::assertFalse($this->visitor(42, 2)->may('notes_write', 1, self::NOTES));
        self::assertTrue($this->visitor(43, 2)->may('notes_write', 1, self::NOTES));
    }

    public function testAdministratorsHaveAllRights(): void
    {
        self::assertTrue($this->visitor(1, 1)->may('anything', 5, self::NOTES));
        self::assertFalse($this->visitor(1, 1)->may('anything', 5, 0), 'A module that is not there');
    }

    public function testModulePermissionsAsksTheVisitor(): void
    {
        $this->groups->grant(self::NOTES, 'note_edit', 9, 2);
        $member = new ModulePermissions('notes', $this->visitor(42, 2), $this->rights);

        self::assertTrue($member->canEdit('note', 9));
        self::assertFalse($member->canEdit('note', 8));
        self::assertFalse($member->isModuleAdmin());
        self::assertTrue((new ModulePermissions('notes', $this->visitor(1, 1), $this->rights))->isModuleAdmin());
    }

    private function visitor(int $uid, int ...$groups): Visitor
    {
        if ($uid === 0) {
            return new Visitor(null, $this->rights);
        }
        $user = new \XoopsUser($uid);
        $user->setGroups($groups);

        return new Visitor($user, $this->rights);
    }
}
