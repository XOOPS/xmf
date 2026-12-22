<?php

declare(strict_types=1);

namespace Xmf\Test\I18n\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;

/** PathGuard::resolveTarget(): paths whose folders a writer still has to create. */
final class PathGuardTargetTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/xmf-target-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/a', 0700, true);
        file_put_contents($this->root . '/a/file.txt', 'x');
    }

    protected function tearDown(): void
    {
        if (is_link($this->root . '/link')) {
            @unlink($this->root . '/link') || @rmdir($this->root . '/link');
        }
        unlink($this->root . '/a/file.txt');
        rmdir($this->root . '/a');
        rmdir($this->root);
    }

    public function testMissingFoldersAreAppendedToTheExistingPart(): void
    {
        $base = PathGuard::resolve($this->root, 'a');

        self::assertSame($base . '/b/c.json', PathGuard::resolveTarget($this->root, 'a/b/c.json'));
        self::assertSame(dirname($base) . '/x/y', PathGuard::resolveTarget($this->root, 'x/./y'));
        self::assertDirectoryDoesNotExist($this->root . '/a/b');
    }

    public function testAnExistingPathResolvesAsBefore(): void
    {
        self::assertSame(PathGuard::resolve($this->root, 'a/file.txt'), PathGuard::resolveTarget($this->root, 'a/file.txt'));
    }

    /** @return array<string, array{string}> */
    public static function refused(): array
    {
        return [
            'parent segment'   => ['new/../../outside'],
            'absolute'         => ['/etc/passwd'],
            'drive'            => ['C:/Windows/x'],
            'NUL byte'         => ["new/a\0b"],
            'stream'           => ['php://filter/x'],
            'device name'      => ['new/CON'],
            'trailing dot'     => ['new./x'],
            'file as a folder' => ['a/file.txt/x'],
        ];
    }

    #[DataProvider('refused')]
    public function testUnsafePathsAreRefused(string $relative): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolveTarget($this->root, $relative);
    }

    public function testALinkOutOfTheRootIsRefused(): void
    {
        if (!@symlink(sys_get_temp_dir(), $this->root . '/link')) {
            self::markTestSkipped('This account may not create symbolic links.');
        }

        $this->expectException(PathException::class);
        PathGuard::resolveTarget($this->root, 'link/new/file.txt');
    }
}
