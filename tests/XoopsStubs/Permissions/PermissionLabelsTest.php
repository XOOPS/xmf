<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xmf\Permissions\PermissionLabels;
use Xmf\Permissions\PermissionWorkbenchRenderer;

final class PermissionLabelsTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testUsesTheSiteLanguageAndKeepsEnglishForMissingTexts(): void
    {
        define('_AM_XMF_PERM_SAVE', 'Alle speichern');
        define('_AM_XMF_PERM_FILTER', '');

        self::assertSame(
            ['save' => 'Alle speichern', 'filter' => 'Filter items', 'copy' => 'Copy'],
            PermissionLabels::translate(['save' => 'Save all changes', 'filter' => 'Filter items', 'copy' => 'Copy']),
        );
        self::assertStringContainsString('Alle speichern', (new PermissionWorkbenchRenderer())->render([], [], []));
        self::assertStringContainsString('Eigener Text', (new PermissionWorkbenchRenderer(['save' => 'Eigener Text']))->render([], [], []));
    }
}
