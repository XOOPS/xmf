<?php

declare(strict_types=1);

namespace Xmf\Test\I18n\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;

/**
 * PathGuard::resolve() and the boundary folder: the folder is trusted and resolved with
 * realpath(), so ".." in it is allowed; the relative path is untrusted and may hold none.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
class PathGuardTest extends TestCase
{
    private function here(): string
    {
        return str_replace('\\', '/', (string) realpath(__DIR__));
    }

    /** A site root such as /var/www/xoops/../xoops still finds its language files. */
    public function testARootWithAParentSegmentIsResolved(): void
    {
        $root = __DIR__ . '/../Security';
        $this->assertSame($this->here() . '/' . basename(__FILE__), PathGuard::resolve($root, basename(__FILE__)));
        $this->assertSame($this->here() . '/new.php', PathGuard::resolve($root, 'new.php'));
    }

    /** The resolved root is still the boundary. */
    public function testARelativePathStillMayNotLeaveARootWithAParentSegment(): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve(__DIR__ . '/../Security', '../TranslatorTest.php');
    }

    public function testARootWithANulByteIsRefused(): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve(__DIR__ . "\0", 'new.php');
    }

    public function testARootWithAStreamMarkerIsRefused(): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve('file://' . __DIR__, 'new.php');
    }

    public function testARootWithABackslashStreamMarkerIsRefused(): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve('file:\\\\' . __DIR__, 'new.php');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function deviceOrStrippedNames(): array
    {
        return [
            'a device'                 => ['CON'],
            'a device with extension'  => ['nul.php'],
            'a device in a folder'     => ['sub/com1.txt'],
            'a device as a folder'     => ['Aux\\x.php'],
            'a trailing dot'           => ['new.php.'],
            'a folder with a space'    => ['sub /x.php'],
            'a superscript COM'        => ['COM¹.php'],
            'a superscript LPT'        => ['lpt³'],
            'COM with 0'               => ['com0.txt'],
        ];
    }

    /** Reject ambiguous components before looking up the path. */
    #[DataProvider('deviceOrStrippedNames')]
    public function testADeviceNameOrAStrippedEndIsRefusedInEveryComponent(string $relative): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve(__DIR__, $relative);
    }

    public function testCanonicalizeRefusesADeviceNameInAFolderThatDoesNotExist(): void
    {
        $this->expectException(PathException::class);
        PathGuard::canonicalize('missing/CON/main.php');
    }

    public function testANameThatOnlyStartsLikeADeviceIsResolved(): void
    {
        $this->assertSame($this->here() . '/console.php', PathGuard::resolve(__DIR__, 'console.php'));
    }
}
