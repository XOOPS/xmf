<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\CapabilityAssignmentStore;
use Xmf\Permissions\PermissionAssignment;
use Xmf\Permissions\PermissionDecision;
use Xmf\Permissions\PermissionSubjectType;

final class CapabilityAssignmentStoreTest extends TestCase
{
    public function testSchemaAndReplaceAssignmentsRoundTrip(): void
    {
        $db = \XoopsSqliteDatabase::create('xoops');
        $store = new CapabilityAssignmentStore($db);

        self::assertTrue($store->ensureSchema());
        self::assertContains('xoops_xmf_permission_assignments', $db->getTableNames());

        self::assertTrue($store->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'conduit_publish'),
            new PermissionAssignment(PermissionSubjectType::User, 43, 'conduit_publish', PermissionDecision::Deny),
            new PermissionAssignment(PermissionSubjectType::Group, 2, 'conduit_publish'),
        ], 1, 'Unit test'));

        $assignments = $store->assignmentsForModule(7);
        self::assertCount(2, $assignments);
        self::assertSame(PermissionSubjectType::User, $assignments[0]->subjectType);
        self::assertSame(42, $assignments[0]->subjectId);
        self::assertSame('conduit_publish', $assignments[0]->capability);
        self::assertSame(PermissionDecision::Grant, $assignments[0]->decision);
        self::assertSame(1, $assignments[0]->itemId);
        self::assertSame(PermissionDecision::Deny, $assignments[1]->decision);
    }

    public function testReplaceAssignmentsClearsOnlyOneSubjectTypeOfOneItem(): void
    {
        $db = \XoopsSqliteDatabase::create('xoops');
        $store = new CapabilityAssignmentStore($db);
        $store->ensureSchema();

        $store->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'view'),
        ]);
        $store->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'view', PermissionDecision::Grant, 5),
        ], null, '', 5);
        $store->replaceAssignments(7, PermissionSubjectType::Group, [
            new PermissionAssignment(PermissionSubjectType::Group, 2, 'view'),
        ]);
        self::assertTrue($store->replaceAssignments(7, PermissionSubjectType::User, []));

        self::assertSame([], $store->assignmentsForSubjectType(7, PermissionSubjectType::User));
        self::assertCount(1, $store->assignmentsForSubjectType(7, PermissionSubjectType::User, 5));
        self::assertCount(1, $store->assignmentsForSubjectType(7, PermissionSubjectType::Group));
    }

    public function testRowsForAnotherItemAreNotWritten(): void
    {
        $store = new CapabilityAssignmentStore(\XoopsSqliteDatabase::create('xoops'));
        $store->ensureSchema();

        $store->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'view', PermissionDecision::Grant, 9),
        ], null, '', 5);

        self::assertSame([], $store->assignmentsForModule(7));
    }

    public function testAFailedInsertRollsBackTheDelete(): void
    {
        $db = \XoopsSqliteDatabase::create('xoops');
        $store = new CapabilityAssignmentStore($db);
        $store->ensureSchema();
        $store->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'view'),
        ]);

        // The same row twice violates the unique key on the second insert.
        self::assertFalse($store->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 43, 'view'),
            new PermissionAssignment(PermissionSubjectType::User, 43, 'view'),
        ]));

        $rows = $store->assignmentsForModule(7);
        self::assertCount(1, $rows);
        self::assertSame(42, $rows[0]->subjectId);
    }

    public function testCapabilityScopedReplaceAndDeleteLeaveOtherCapabilitiesAlone(): void
    {
        $store = new CapabilityAssignmentStore(\XoopsSqliteDatabase::create('xoops'));
        $store->ensureSchema();
        // Two scopes (e.g. categories and forums) share item id 5.
        $store->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'category_view', PermissionDecision::Grant, 5),
            new PermissionAssignment(PermissionSubjectType::User, 42, 'forum_post', PermissionDecision::Grant, 5),
        ], null, '', 5);

        self::assertTrue($store->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 43, 'category_view', PermissionDecision::Deny, 5),
            new PermissionAssignment(PermissionSubjectType::User, 43, 'forum_post', PermissionDecision::Deny, 5),
        ], null, '', 5, ['category_view']));

        $rows = array_map(
            static fn(PermissionAssignment $r): string => $r->subjectId . ':' . $r->capability . ':' . $r->decision->value,
            $store->assignmentsForModule(7, [5]),
        );
        sort($rows);
        self::assertSame(['42:forum_post:grant', '43:category_view:deny'], $rows);

        self::assertTrue($store->deleteItem(7, 5, ['forum_post']));
        self::assertCount(1, $store->assignmentsForModule(7, [5]));
        self::assertTrue($store->replaceAssignments(7, PermissionSubjectType::User, [], null, '', 5, []), 'no capabilities = nothing to do');
        self::assertCount(1, $store->assignmentsForModule(7, [5]));
    }

    public function testSubjectAndItemQueries(): void
    {
        $store = new CapabilityAssignmentStore(\XoopsSqliteDatabase::create('xoops'));
        $store->ensureSchema();
        $store->replaceAssignments(7, PermissionSubjectType::User, [
            new PermissionAssignment(PermissionSubjectType::User, 42, 'view', PermissionDecision::Grant, 5),
            new PermissionAssignment(PermissionSubjectType::User, 43, 'view', PermissionDecision::Grant, 5),
        ], null, '', 5);

        self::assertCount(1, $store->assignmentsForSubject(7, PermissionSubjectType::User, 42));
        self::assertCount(2, $store->assignmentsForModule(7, [5, 6]));
        self::assertSame([], $store->assignmentsForModule(7, []));
        self::assertTrue($store->deleteItem(7, 5));
        self::assertSame([], $store->assignmentsForModule(7));
    }
}
