<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\CapabilityAssignmentStore;
use Xmf\Permissions\CapabilityDefinition;
use Xmf\Permissions\PermissionAssignment;
use Xmf\Permissions\PermissionDecision;
use Xmf\Permissions\PermissionMatrixService;
use Xmf\Permissions\PermissionPage;
use Xmf\Permissions\PermissionScope;
use Xmf\Permissions\PermissionScopeStore;
use Xmf\Permissions\PermissionSection;
use Xmf\Permissions\PermissionWorkbench;
use Xmf\Permissions\PermissionWorkbenchRenderer;
use Xmf\Permissions\PermissionSubjectType;

require_once __DIR__ . '/InMemoryGroupPermissionGateway.php';

final class PermissionMatrixServiceTest extends TestCase
{
    private InMemoryGroupPermissionGateway $groups;
    private CapabilityAssignmentStore $assignments;
    private PermissionMatrixService $service;
    private PermissionScope $categories;

    /** @var list<CapabilityDefinition> */
    private array $capabilities;

    protected function setUp(): void
    {
        $db = \XoopsSqliteDatabase::create('xoops');
        $this->groups = new InMemoryGroupPermissionGateway();
        $this->assignments = new CapabilityAssignmentStore($db);
        $members = new class {
            /** @var array<int, string> */
            private array $users = [42 => 'alice', 43 => 'bob'];

            /** @return array<int, string> */
            public function getGroupList(): array
            {
                return [1 => 'Webmasters', 2 => 'Registered Users', 3 => 'Anonymous Users'];
            }

            public function getUser(int $uid): ?\XoopsUser
            {
                return isset($this->users[$uid]) ? $this->make($uid) : null;
            }

            /** @return list<\XoopsUser> */
            public function getUsers(\Criteria $criteria): array
            {
                $uid = array_search($criteria->getValue(), $this->users, true);

                return $uid === false ? [] : [$this->make($uid)];
            }

            private function make(int $uid): \XoopsUser
            {
                $user = new \XoopsUser($uid);
                $user->assignVar('uname', $this->users[$uid]);

                return $user;
            }
        };
        $this->service = new PermissionMatrixService(
            $this->groups,
            $this->assignments,
            new PermissionScopeStore($db),
            $members,
            [1],
        );
        self::assertTrue($this->service->ensureSchema());
        $this->categories = new PermissionScope('category', static fn(int $id): ?int => $id === 11 ? 10 : null);
        $this->capabilities = [
            new CapabilityDefinition('view', 'View'),
            new CapabilityDefinition('post', 'Post'),
        ];
    }

    public function testSaveWritesGroupsAndUsersOfOneItem(): void
    {
        self::assertTrue($this->service->save(7, $this->capabilities, [
            PermissionMatrixService::FIELD_GROUPS => ['view' => [2 => '1', 3 => '1'], 'post' => [2 => '1']],
            PermissionMatrixService::FIELD_USERS => ['post' => [-1 => '1']],
            PermissionMatrixService::FIELD_USER_DENIALS => ['view' => [42 => '1']],
            PermissionMatrixService::FIELD_USER_LOOKUP => [-1 => ['uid' => '', 'uname' => 'bob'], 42 => ['uid' => '42']],
        ], 10, 99, 'test'));

        self::assertSame([1, 2, 3], $this->groups->groupIds('view', 10, 7), 'webmasters always granted');
        self::assertSame([1, 2], $this->groups->groupIds('post', 10, 7));
        self::assertSame([], $this->groups->groupIds('view', PermissionScope::MODULE_ITEM_ID, 7), 'other items untouched');

        $rows = $this->assignments->assignmentsForSubjectType(7, PermissionSubjectType::User, 10);
        self::assertCount(2, $rows);
        self::assertSame([42, 'view', PermissionDecision::Deny], [$rows[0]->subjectId, $rows[0]->capability, $rows[0]->decision]);
        self::assertSame([43, 'post', PermissionDecision::Grant], [$rows[1]->subjectId, $rows[1]->capability, $rows[1]->decision]);
    }

    public function testMatricesShowTheSavedState(): void
    {
        $this->groups->grant(7, 'view', 10, 2);
        $this->assignments->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'post', PermissionDecision::Grant, 10),
        ], null, '', 10);

        $groups = $this->service->groupMatrix(7, $this->capabilities, 10);
        $users = $this->service->userMatrix(7, $this->capabilities, 10, 2);

        self::assertSame(['Webmasters', 'Registered Users', 'Anonymous Users'], array_map(static fn($s) => $s->label, $groups->subjects));
        self::assertTrue($groups->subjects[0]->locked);
        self::assertTrue($groups->isGranted($groups->subjects[1], $this->capabilities[0]));
        self::assertFalse($groups->isGranted($groups->subjects[2], $this->capabilities[0]));
        self::assertSame(['alice', '', ''], array_map(static fn($s) => $s->label, $users->subjects), 'one user + 2 blank rows');
        self::assertTrue($users->isGranted($users->subjects[0], $this->capabilities[1]));
    }

    public function testOwnRightsStartAsACopyAndClearingThemRemovesTheItemRows(): void
    {
        $this->groups->grant(7, 'view', PermissionScope::DEFAULT_ITEM_ID, 2, 3);
        $this->assignments->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'view', PermissionDecision::Deny, 0),
        ], null, '', 0);

        self::assertSame(0, $this->service->sourceItemId(7, $this->categories, 11));
        self::assertTrue($this->service->setOwnRights(7, $this->categories, $this->capabilities, 10, true));
        self::assertTrue($this->service->hasOwnRights(7, $this->categories, 10));
        self::assertSame(10, $this->service->sourceItemId(7, $this->categories, 11));
        self::assertSame([2, 3], $this->groups->groupIds('view', 10, 7));
        self::assertCount(1, $this->assignments->assignmentsForSubjectType(7, PermissionSubjectType::User, 10));

        self::assertTrue($this->service->setOwnRights(7, $this->categories, $this->capabilities, 10, false));
        self::assertFalse($this->service->hasOwnRights(7, $this->categories, 10));
        self::assertSame([], $this->groups->groupIds('view', 10, 7));
        self::assertSame([], $this->assignments->assignmentsForSubjectType(7, PermissionSubjectType::User, 10));
        self::assertSame([2, 3], $this->groups->groupIds('view', 0, 7), 'defaults untouched');
    }

    public function testSavingAnInheritingItemIsRefusedWhenTheScopeIsGiven(): void
    {
        $post = [PermissionMatrixService::FIELD_GROUPS => ['view' => [2 => '1']]];

        self::assertFalse($this->service->save(7, $this->capabilities, $post, 10, null, '', $this->categories));
        self::assertSame([], $this->groups->groupIds('view', 10, 7));

        self::assertTrue($this->service->save(7, $this->capabilities, $post, 0, null, '', $this->categories), 'the defaults are always editable');
        $this->service->setOwnRights(7, $this->categories, $this->capabilities, 10, true);
        self::assertTrue($this->service->save(7, $this->capabilities, $post, 10, null, '', $this->categories));
    }

    public function testSaveUsersLeavesGroupRowsAlone(): void
    {
        $this->groups->grant(7, 'view', 10, 2, 3);

        self::assertTrue($this->service->saveUsers(7, $this->capabilities, [
            PermissionMatrixService::FIELD_USERS => ['post' => [42 => '1']],
            PermissionMatrixService::FIELD_USER_LOOKUP => [42 => ['uid' => '42']],
        ], 10));

        self::assertSame([2, 3], $this->groups->groupIds('view', 10, 7), 'no group field posted, groups kept');
        self::assertCount(1, $this->assignments->assignmentsForSubjectType(7, PermissionSubjectType::User, 10));
        self::assertFalse($this->service->saveUsers(7, $this->capabilities, [], 11, null, '', $this->categories), 'inheriting item refused');
    }

    public function testWorkbenchShowsInheritedRightsAndNeverWritesAnInheritingItem(): void
    {
        [$workbench, $sections] = $this->workbench();
        $this->groups->grant(7, 'view', 0, 2, 3);

        self::assertSame(['cats' => [10 => 0, 11 => 0]], $workbench->inheriting(7, $sections));
        self::assertSame([2, 3, 1], $workbench->state(7, $sections)['cats']['view'][11], 'shows the defaults');

        $changed = $workbench->save(7, $sections, [
            PermissionWorkbench::FIELD => ['cats' => ['view' => [0 => [2 => '1'], 11 => [3 => '1']]]],
            PermissionWorkbench::FIELD_CELLS => ['cats' => 'view|0,view|10,view|11'],
            PermissionWorkbench::FIELD_OWN => ['cats' => [10 => '0', 11 => '0']],
        ]);

        self::assertSame(1, $changed, 'only the defaults changed');
        self::assertSame([1, 2], $this->groups->groupIds('view', 0, 7));
        self::assertSame([], $this->groups->groupIds('view', 11, 7), 'inheriting: posted cells ignored');
    }

    public function testWorkbenchOwnSwitchCopiesThenWritesAndOffDropsTheRows(): void
    {
        [$workbench, $sections] = $this->workbench();
        $this->groups->grant(7, 'view', 0, 2, 3);
        $cells = ['cats' => 'view|0,view|10,view|11'];

        $changed = $workbench->save(7, $sections, [
            PermissionWorkbench::FIELD => ['cats' => ['view' => [0 => [2 => '1', 3 => '1'], 10 => [2 => '1']]]],
            PermissionWorkbench::FIELD_CELLS => $cells,
            PermissionWorkbench::FIELD_OWN => ['cats' => [10 => '1', 11 => '0']],
        ]);

        self::assertSame(2, $changed, 'switch on + its cell (copied 2,3, posted 2)');
        self::assertTrue($this->service->hasOwnRights(7, $this->categories, 10));
        self::assertSame([1, 2], $this->groups->groupIds('view', 10, 7));
        self::assertSame(10, $workbench->inheriting(7, $sections)['cats'][11], 'child now inherits from 10');

        $workbench->save(7, $sections, [
            PermissionWorkbench::FIELD => ['cats' => ['view' => [10 => [2 => '1']]]],
            PermissionWorkbench::FIELD_CELLS => ['cats' => 'view|10,view|11'],
            PermissionWorkbench::FIELD_OWN => ['cats' => [10 => '0']],
        ]);
        self::assertFalse($this->service->hasOwnRights(7, $this->categories, 10));
        self::assertSame([], $this->groups->groupIds('view', 10, 7), 'switched off: rows dropped, posted cells ignored');
        self::assertSame([2, 3], $this->groups->groupIds('view', 0, 7), 'defaults untouched (unchanged cell, webmasters implicit)');
    }

    public function testWorkbenchRendersOwnSwitchesAndCapabilityRows(): void
    {
        [$workbench, $sections] = $this->workbench();
        $sections[] = new PermissionSection('module', 'Module', $this->capabilities, [PermissionScope::MODULE_ITEM_ID => 'Module']);
        $renderer = new PermissionWorkbenchRenderer();

        $html = $renderer->render(
            $sections,
            $workbench->state(7, $sections),
            $workbench->groups(),
            [1],
            '',
            $workbench->inheriting(7, $sections),
            $renderer->panel('users', 'Users', '<input name="u" value="x">'),
        );

        self::assertStringContainsString('<input type="hidden" name="xmf_perm_own[cats][10]" value="0"><label class="xmfwb-own"><input type="checkbox" value="1" data-own="10" name="xmf_perm_own[cats][10]">', $html, 'inherits: unticked');
        self::assertStringNotContainsString('xmf_perm_own[cats][0]', $html, 'the defaults have no switch');
        self::assertStringContainsString('name="xmf_perm[cats][view][11][2]" value="1" data-g="2" data-i="11" data-item="11" aria-label="Sport — Registered Users" disabled>', $html);
        self::assertStringContainsString('name="xmf_perm[module][post][1][2]" value="1" data-g="2" data-i="post" data-item="1"', $html, 'capability rows');
        self::assertStringNotContainsString('data-tab="post"', $html, 'one item: rows, not tabs');
        self::assertStringContainsString('<details class="xmfwb-section xmfwb-extra" open data-section="users">', $html);
        self::assertLessThan(strpos($html, 'xmfwb-savebar'), strpos($html, 'name="u"'), 'panel inside the workbench, before Save');

        $tabs = $renderer->render([new PermissionSection('tabs', 'Tabs', $this->capabilities, [10 => 'A', 11 => 'B'], scope: $this->categories)], [], $workbench->groups());
        self::assertStringContainsString('<label class="xmfwb-own is-copy"><input type="checkbox" value="1" data-own="10" checked>', $tabs, 'second panel: no field, hidden without scripts');
        self::assertSame(1, substr_count($tabs, 'type="checkbox" value="1" data-own="10" name='), 'one field per item');
    }

    /** @return array{0: PermissionWorkbench, 1: list<PermissionSection>} */
    private function workbench(): array
    {
        $members = new class {
            /** @return array<int, string> */
            public function getGroupList(): array
            {
                return [1 => 'Webmasters', 2 => 'Registered Users', 3 => 'Anonymous Users'];
            }
        };

        return [
            new PermissionWorkbench($this->groups, $members, [1], $this->service),
            [new PermissionSection('cats', 'Categories', [$this->capabilities[0]], [0 => 'Defaults', 10 => 'News', 11 => 'Sport'], '', [11 => 1], $this->categories)],
        ];
    }

    public function testPageSavesTheUserTableOnlyForItsItemWithOwnRights(): void
    {
        [$workbench, $sections] = $this->workbench();
        $users = [
            PermissionMatrixService::FIELD_USERS => ['view' => [42 => '1']],
            PermissionMatrixService::FIELD_USER_LOOKUP => [42 => ['uid' => '42']],
        ];
        $page = fn(int $item): PermissionPage => new PermissionPage(7, $sections, [], 'cats', 'permissions.php', $item, $workbench, $this->service);

        self::assertSame(0, $page(10)->save($users + [PermissionPage::FIELD_USERS_ITEM => 11]), 'posted for another item: ignored');
        self::assertSame(0, $page(10)->save($users + [PermissionPage::FIELD_USERS_ITEM => 10]), 'item inherits: ignored');
        self::assertSame([], $this->assignments->assignmentsForSubjectType(7, PermissionSubjectType::User, 10));

        self::assertSame(2, $page(10)->save($users + [
            PermissionWorkbench::FIELD_OWN => ['cats' => [10 => '1']],
            PermissionPage::FIELD_USERS_ITEM => 10,
        ]), 'own rights switched on in the same save, and the right of one user');
        self::assertCount(1, $this->assignments->assignmentsForSubjectType(7, PermissionSubjectType::User, 10));

        self::assertSame(1, $page(0)->save($users + [PermissionPage::FIELD_USERS_ITEM => 0]), 'the defaults always take users');
        self::assertCount(1, $this->assignments->assignmentsForSubjectType(7, PermissionSubjectType::User, 0));
    }

    public function testPageCountsTheChangedRightsOfSingleUsers(): void
    {
        [$workbench, $sections] = $this->workbench();
        $save = fn(array $fields): int|false => (new PermissionPage(7, $sections, [], 'cats', 'permissions.php', 0, $workbench, $this->service))
            ->save($fields + [
                PermissionMatrixService::FIELD_USER_LOOKUP => [42 => ['uid' => '42'], 43 => ['uid' => '43']],
                PermissionPage::FIELD_USERS_ITEM => 0,
            ]);
        $grantBoth = [PermissionMatrixService::FIELD_USERS => ['view' => [42 => '1', 43 => '1']]];

        self::assertSame(2, $save($grantBoth), 'two users granted');
        self::assertSame(0, $save($grantBoth), 'nothing changed');
        self::assertSame(1, $save([
            PermissionMatrixService::FIELD_USERS => ['view' => [42 => '1']],
            PermissionMatrixService::FIELD_USER_DENIALS => ['view' => [43 => '1']],
        ]), 'a grant that becomes a denial is one change');
        self::assertSame(2, $save([]), 'both removed');
    }

    public function testPageRendersTheFormTokenAndAReadOnlyUserTableForAnInheritingItem(): void
    {
        [$workbench, $sections] = $this->workbench();
        $GLOBALS['xoopsSecurity'] = new class {
            public function getTokenHTML(): string
            {
                return '<input type="hidden" name="XOOPS_TOKEN_REQUEST" value="t">';
            }
        };

        $inheriting = (new PermissionPage(7, $sections, ['users' => 'Leute'], 'cats', 'permissions.php?op=x', 11, $workbench, $this->service))->render();
        $own = (new PermissionPage(7, $sections, [], 'cats', 'permissions.php', 99, $workbench, $this->service))->render();
        unset($GLOBALS['xoopsSecurity']);

        self::assertStringStartsWith('<form method="post" action="permissions.php?op=x&amp;item=11"><input type="hidden" name="XOOPS_TOKEN_REQUEST"', $inheriting);
        self::assertStringContainsString('data-url="permissions.php?op=x&amp;item="', $inheriting);
        self::assertStringContainsString('<option value="11" selected>&nbsp;&nbsp;Sport</option>', $inheriting, 'tree depth indents');
        self::assertStringContainsString('Leute', $inheriting, 'labels translate');
        self::assertStringNotContainsString(PermissionPage::FIELD_USERS_ITEM, $inheriting, 'inherits: user table not posted');
        self::assertStringContainsString('name="' . PermissionPage::FIELD_USERS_ITEM . '" value="0"', $own, 'unknown item falls back to the first');
        self::assertStringEndsWith('</form>', $own);
    }

    public function testPageRejectsAnUnknownUserSection(): void
    {
        [$workbench, $sections] = $this->workbench();

        $this->expectException(\InvalidArgumentException::class);
        new PermissionPage(7, $sections, [], 'nope', 'permissions.php', null, $workbench, $this->service); // NOSONAR the constructor is under test
    }

    public function testDeleteItemRemovesRightsAndTheOwnMarker(): void
    {
        $this->service->setOwnRights(7, $this->categories, $this->capabilities, 10, true);
        $this->groups->grant(7, 'post', 10, 2);

        self::assertTrue($this->service->deleteItem(7, $this->capabilities, 10, $this->categories));
        self::assertSame([], $this->groups->groupIds('post', 10, 7));
        self::assertFalse($this->service->hasOwnRights(7, $this->categories, 10));
    }
}
