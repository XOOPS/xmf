<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Request;

/**
 * Request::getHeader() reads Content-Type and Content-Length, which PHP
 * stores as CONTENT_TYPE / CONTENT_LENGTH (no HTTP_ prefix), and resetHeaders() drops the
 * per-process header cache.
 *
 * Runs on the CLI, where apache_request_headers() does not exist: the $_SERVER branch.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
#[CoversClass(Request::class)]
final class RequestHeaderTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $server = [];

    protected function setUp(): void
    {
        // saved first: tearDown() runs after a skip too, and puts this back
        $this->server = $_SERVER;
        if (function_exists('apache_request_headers')) {
            self::markTestSkipped('apache_request_headers() exists: the $_SERVER branch does not run.');
        }
        Request::resetHeaders();
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        Request::resetHeaders();
    }

    #[Test]
    public function httpHeadersAreReadAsBefore(): void
    {
        $_SERVER['HTTP_USER_AGENT'] = 'Probe/1.0';
        $_SERVER['HTTP_X_CUSTOM_THING'] = 'yes';
        self::assertSame('Probe/1.0', Request::getHeader('User-Agent'));
        self::assertSame('Probe/1.0', Request::getHeader('user-agent'));
        self::assertSame('yes', Request::getHeader('X-Custom-Thing'));
        self::assertSame('fallback', Request::getHeader('X-Missing', 'fallback'));
        self::assertSame('', Request::getHeader('X-Missing'));
    }

    #[Test]
    public function contentTypeAndLengthAreRead(): void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $_SERVER['CONTENT_LENGTH'] = '42';
        self::assertSame('application/json', Request::getHeader('Content-Type'));
        self::assertSame('42', Request::getHeader('content-length'));
    }

    #[Test]
    public function anHttpPrefixedValueWins(): void
    {
        $_SERVER['HTTP_CONTENT_TYPE'] = 'text/plain';
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        self::assertSame('text/plain', Request::getHeader('Content-Type'));
    }

    #[Test]
    public function headersAreCachedUntilReset(): void
    {
        $_SERVER['HTTP_X_PROBE'] = 'first';
        self::assertSame('first', Request::getHeader('X-Probe'));
        $_SERVER['HTTP_X_PROBE'] = 'second';
        self::assertSame('first', Request::getHeader('X-Probe'), 'one read per process, as before');
        Request::resetHeaders();
        self::assertSame('second', Request::getHeader('X-Probe'));
    }

    #[Test]
    public function nonStringValuesAreIgnored(): void
    {
        $_SERVER['HTTP_X_ARRAY'] = ['a'];
        $_SERVER['CONTENT_LENGTH'] = 42;
        self::assertSame('none', Request::getHeader('X-Array', 'none'));
        self::assertSame('none', Request::getHeader('Content-Length', 'none'));
    }

    #[Test]
    public function aHostileValueIsCleanedAsBefore(): void
    {
        $_SERVER['CONTENT_TYPE'] = "text/html<script>alert(1)</script>";
        self::assertStringNotContainsString('<script>', Request::getHeader('Content-Type'));
    }
}
