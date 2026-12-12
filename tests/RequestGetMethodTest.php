<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Request;

/**
 * Request::getMethod() returns '' when REQUEST_METHOD is missing
 * or not a string, and still returns the uppercased method otherwise.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
#[CoversClass(Request::class)]
final class RequestGetMethodTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $server = [];

    protected function setUp(): void
    {
        $this->server = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
    }

    #[Test]
    public function aStringMethodIsUppercased(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'get';
        self::assertSame('GET', Request::getMethod());

        $_SERVER['REQUEST_METHOD'] = 'POST';
        self::assertSame('POST', Request::getMethod());

        $_SERVER['REQUEST_METHOD'] = '';
        self::assertSame('', Request::getMethod());
    }

    /**
     * getMethod() raises no PHP warning, notice or
     * deprecation. Counts what error_reporting(E_ALL) reports; an error silenced with @ is not counted.
     */
    private static function methodWithoutNotices(): string
    {
        $raised = [];
        $level = error_reporting(E_ALL);
        set_error_handler(static function (int $severity, string $message) use (&$raised): bool {
            if ((error_reporting() & $severity) !== 0) {
                $raised[] = $message;
            }

            return true;
        });
        try {
            $method = Request::getMethod();
        } finally {
            restore_error_handler();
            error_reporting($level);
        }
        self::assertSame([], $raised, 'getMethod() raised a PHP warning, notice or deprecation');

        return $method;
    }

    #[Test]
    public function aMissingMethodIsEmptyAndNotGet(): void
    {
        unset($_SERVER['REQUEST_METHOD']);
        self::assertSame('', self::methodWithoutNotices());
    }

    #[Test]
    public function aNonStringMethodIsEmpty(): void
    {
        $_SERVER['REQUEST_METHOD'] = ['GET'];
        self::assertSame('', self::methodWithoutNotices());

        $_SERVER['REQUEST_METHOD'] = 1;
        self::assertSame('', self::methodWithoutNotices());

        $_SERVER['REQUEST_METHOD'] = null;
        self::assertSame('', self::methodWithoutNotices());
    }

    #[Test]
    public function aHostileStringIsUppercasedAndNotRewritten(): void
    {
        $_SERVER['REQUEST_METHOD'] = "get\r\nX-Injected: 1";
        self::assertSame("GET\r\nX-INJECTED: 1", Request::getMethod());
    }
}
