<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\CapabilityDefinition;
use Xmf\Permissions\PermissionAssignment;
use Xmf\Permissions\PermissionDecision;
use Xmf\Permissions\PermissionMatrix;
use Xmf\Permissions\PermissionMatrixRenderer;
use Xmf\Permissions\PermissionSubject;
use Xmf\Permissions\PermissionSubjectType;

final class PermissionMatrixRendererTest extends TestCase
{
    public function testGroupMatrixEscapesLabelsAndLocksAdminSubject(): void
    {
        $matrix = new PermissionMatrix(
            [new CapabilityDefinition('publish', 'Publish <script>')],
            [new PermissionSubject(PermissionSubjectType::Group, 1, 'Webmasters', true)],
        );

        $html = (new PermissionMatrixRenderer())->renderGroupMatrix($matrix);

        self::assertStringContainsString('Publish &lt;script&gt;', $html);
        self::assertStringContainsString('class="xmf-permission-matrix__toggle" type="checkbox" data-permission-toggle="publish"', $html);
        self::assertStringContainsString('data-subject-toggle="1" checked disabled', $html);
        self::assertStringContainsString('name="permissions[publish][1]"', $html);
        self::assertStringNotContainsString('user_permission_denials', $html);
    }

    public function testUserMatrixIncludesLookupColumnsAndCheckedAssignments(): void
    {
        $matrix = new PermissionMatrix(
            [new CapabilityDefinition('moderate', 'Moderate')],
            [new PermissionSubject(PermissionSubjectType::User, 42, 'alice')],
            [new PermissionAssignment(PermissionSubjectType::User, 42, 'moderate')],
        );

        $html = (new PermissionMatrixRenderer())->renderUserMatrix($matrix);

        self::assertStringContainsString('name="user_permissions_lookup[42][uid]" value="42"', $html);
        self::assertStringContainsString('name="user_permissions_lookup[42][uname]" value="alice"', $html);
        self::assertStringContainsString('name="user_permissions[moderate][42]"', $html);
        self::assertStringContainsString('data-permission-cell="moderate:42" checked', $html);
    }

    public function testUserMatrixRendersDenyControlsWithTranslatedLabels(): void
    {
        $matrix = new PermissionMatrix(
            [new CapabilityDefinition('publish', 'Publish')],
            [new PermissionSubject(PermissionSubjectType::User, 42, 'alice')],
            [new PermissionAssignment(PermissionSubjectType::User, 42, 'publish', PermissionDecision::Deny)],
        );

        $html = (new PermissionMatrixRenderer(['deny' => 'Verweigern', 'uname' => 'Benutzer']))->renderUserMatrix($matrix);

        self::assertStringContainsString('name="user_permission_denials[publish][42]"', $html);
        self::assertStringContainsString('data-permission-decision="deny" data-permission-cell="publish:42" checked', $html);
        self::assertStringContainsString('<span aria-hidden="true">Verweigern</span>', $html);
        self::assertStringContainsString('<th scope="col">Benutzer</th>', $html);
    }

    public function testReadOnlyDisablesEveryInput(): void
    {
        $matrix = new PermissionMatrix(
            [new CapabilityDefinition('view', 'View')],
            [new PermissionSubject(PermissionSubjectType::Group, 2, 'Users')],
            [new PermissionAssignment(PermissionSubjectType::Group, 2, 'view')],
        );

        $html = (new PermissionMatrixRenderer())->renderGroupMatrix($matrix, 'Group', true);

        self::assertSame(
            substr_count($html, '<input '),
            substr_count($html, ' disabled'),
            'every input must be disabled',
        );
    }

    public function testAssetsAreEmittedOncePerRenderer(): void
    {
        $matrix = new PermissionMatrix([new CapabilityDefinition('view', 'View')], []);
        $renderer = new PermissionMatrixRenderer();

        $first = $renderer->renderGroupMatrix($matrix);
        $second = $renderer->renderUserMatrix($matrix);

        self::assertStringContainsString('<script>', $first);
        self::assertStringContainsString('<style>', $first);
        self::assertStringNotContainsString('<script>', $second);
        self::assertStringNotContainsString('<style>', $second);
    }
}
