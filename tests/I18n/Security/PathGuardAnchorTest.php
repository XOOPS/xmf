<?php

declare(strict_types=1);

namespace Xmf\Tests\I18n\Security;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;

/**
 * The component checks anchor at the true end of the string. With "$" a
 * trailing newline passed ("en\n" matched /^[a-z]+$/).
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
#[CoversClass(PathGuard::class)]
final class PathGuardAnchorTest extends TestCase
{
    #[Test]
    #[\PHPUnit\Framework\Attributes\TestWith(['child/../new.php'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['child\\..\\new.php'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['fixture://name.php'])]
    public function unsafePathSyntaxIsRefused(string $path): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve(__DIR__, $path);
    }

    #[Test]
    #[\PHPUnit\Framework\Attributes\TestWith(['canonicalize'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['assertExtension'])]
    public function publicPathChecksRefuseAnUnsafePhpPath(string $method): void
    {
        $this->expectException(PathException::class);
        PathGuard::$method('sub/../label.php');
    }

    #[Test]
    public function onlyTheFinalComponentMayBeMissing(): void
    {
        self::assertSame(str_replace('\\', '/', __DIR__) . '/new.php', PathGuard::resolve(__DIR__, 'new.php'));
        $this->expectException(PathException::class);
        PathGuard::resolve(__DIR__, 'absent-parent/new.php');
    }

    #[Test]
    public function missingLocaleStillFallsBackToEnglish(): void
    {
        $loader = new class extends \Xmf\Language {
            protected static function loadFile($filename): bool
            {
                return is_file($filename) && basename(dirname($filename)) === 'english';
            }
        };
        self::assertTrue($loader::load('global', '', 'missing_conformance_locale'));
    }

    #[Test]
    public function validNamesStillPass(): void
    {
        self::assertSame('system', PathGuard::dirname('system'));
        self::assertSame('my_module-2', PathGuard::dirname('my_module-2'));
        self::assertSame(str_repeat('a', 50), PathGuard::dirname(str_repeat('a', 50)));
        self::assertSame('admin', PathGuard::domain('admin'));
        self::assertSame(str_repeat('a', 32), PathGuard::domain(str_repeat('a', 32)));
        self::assertTrue(PathGuard::isSafeComponent('main.php'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function trailingNewlineProvider(): array
    {
        return [
            'LF'        => ["system\n"],
            'CRLF'      => ["system\r\n"],
            'only LF'   => ["\n"],
            'LF inside' => ["sys\ntem"],
        ];
    }

    #[Test]
    #[DataProvider('trailingNewlineProvider')]
    public function dirnameRefusesANewline(string $value): void
    {
        $this->expectException(PathException::class);
        PathGuard::dirname($value);
    }

    #[Test]
    #[DataProvider('trailingNewlineProvider')]
    public function domainRefusesANewline(string $value): void
    {
        $this->expectException(PathException::class);
        PathGuard::domain($value);
    }

    #[Test]
    #[DataProvider('trailingNewlineProvider')]
    public function safeComponentRefusesANewline(string $value): void
    {
        self::assertFalse(PathGuard::isSafeComponent($value));
    }

    #[Test]
    public function boundariesAndEmptyAreRefused(): void
    {
        self::assertFalse(PathGuard::isSafeComponent(''));
        self::assertFalse(PathGuard::isSafeComponent('..'));
        $this->expectException(PathException::class);
        PathGuard::dirname(str_repeat('a', 51));
    }

    #[Test]
    public function anEmptyDomainIsRefused(): void
    {
        $this->expectException(PathException::class);
        PathGuard::domain('');
    }
}
