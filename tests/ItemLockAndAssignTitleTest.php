<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Metagen;
use Xmf\Permissions\CoreGroupPermissionGateway;

/**
 * Specified behavior of CoreGroupPermissionGateway::withItemLock() and Metagen::assignTitle()
 * that the other tests do not cover.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class ItemLockAndAssignTitleTest extends TestCase
{
    /**
     * Without a granted lock the operation does not run. The handler has
     * no database of its own; the core test database grants no advisory lock.
     */
    #[Test]
    public function withItemLockDoesNotRunUnlocked(): void
    {
        $handler = new class () {
            public function getGroupIds(): array { return []; }
            public function getObjects(): array { return []; }
            public function deleteByModule(): bool { return true; }
            public function addRight(): bool { return true; }
        };
        $ran = false;

        $run = (new CoreGroupPermissionGateway($handler))->withItemLock(1, 2, static function () use (&$ran): string {
            $ran = true;
            return 'done';
        });

        self::assertSame(['locked' => false, 'result' => null], $run);
        self::assertFalse($ran);
    }

    /**
     * A connection that is not core's MySQL class (the handler's own `$db`,
     * duck-typed): the operation runs only when GET_LOCK answers 1, and the lock is released.
     * Refused (0), a failed query, and a connection without prefix() all fail closed.
     *
     * @return iterable<string, array{string, bool}>
     */
    public static function foreignConnections(): iterable
    {
        yield 'lock refused' => ['0', false];
        yield 'query fails' => ['fail', false];
        yield 'no prefix()' => ['noprefix', false];
        yield 'lock granted' => ['1', true];
    }

    #[Test]
    #[\PHPUnit\Framework\Attributes\DataProvider('foreignConnections')]
    public function withItemLockOnAForeignConnection(string $answer, bool $runs): void
    {
        $db = $answer === 'noprefix' ? new class () {
            public function quote(string $s): string { return "'" . addslashes($s) . "'"; }
        } : new class ($answer) {
            /** @var list<string> */
            public array $sql = [];
            public function __construct(private string $answer) {}
            public function prefix(string $t): string { return 'x_' . $t; }
            public function quote(string $s): string { return "'" . addslashes($s) . "'"; }
            public function query(string $sql): object|false
            {
                $this->sql[] = $sql;
                return $this->answer === 'fail' ? false : new \ArrayObject();
            }
            public function isResultSet(mixed $r): bool { return is_object($r); }
            /** @return array<string, string> */
            public function fetchArray(mixed $r): array { return ['acquired' => $this->answer]; }
            public function freeRecordSet(mixed $r): void {}
            public function errno(): int { return 0; }
        };
        $handler = new class ($db) {
            public function __construct(public object $db) {}
            public function getGroupIds(): array { return []; }
            public function getObjects(): array { return []; }
            public function deleteByModule(): bool { return true; }
            public function addRight(): bool { return true; }
        };
        $ran = false;

        $run = (new CoreGroupPermissionGateway($handler))->withItemLock(1, 2, static function () use (&$ran): string {
            $ran = true;
            return 'done';
        });

        self::assertSame($runs ? ['locked' => true, 'result' => 'done'] : ['locked' => false, 'result' => null], $run);
        self::assertSame($runs, $ran);
        if ($runs) {
            self::assertStringContainsString('RELEASE_LOCK', implode("\n", $db->sql));
        }
    }

    /**
     * GET_LOCK ran but its answer could not be read: the lock it may have taken is released
     * once, and the operation does not run. An answer that was read stands, also when freeing
     * the result fails. When query() itself throws, or the answer was read (0, or NULL for an
     * error), no RELEASE_LOCK is sent for the failed lock: a session counts its holds of one
     * lock, so it would drop an outer hold.
     *
     * @return iterable<string, array{string, ?string, bool, int}>
     */
    public static function failedLockReads(): iterable
    {
        yield 'fetchArray() throws' => ['fetch', '1', false, 1];
        yield 'freeRecordSet() throws after a granted lock' => ['free', '1', true, 1];
        yield 'freeRecordSet() throws after a refused lock' => ['free', '0', false, 0];
        yield 'GET_LOCK answers NULL' => ['', null, false, 0];
        yield 'query() throws' => ['query', '1', false, 0];
    }

    #[Test]
    #[\PHPUnit\Framework\Attributes\DataProvider('failedLockReads')]
    public function withItemLockReleasesALockWhoseAnswerWasLost(string $throwIn, ?string $answer, bool $runs, int $releases): void
    {
        $db = new class ($throwIn, $answer) {
            /** @var list<string> */
            public array $sql = [];
            public function __construct(private string $throwIn, private ?string $answer) {}
            public function prefix(string $t): string { return 'x_' . $t; }
            public function quote(string $s): string { return "'" . addslashes($s) . "'"; }
            public function query(string $sql): object
            {
                $this->sql[] = $sql;
                if ($this->throwIn === 'query' && str_contains($sql, 'GET_LOCK')) {
                    throw new \RuntimeException('query');
                }
                return new \ArrayObject([str_contains($sql, 'GET_LOCK') ? 'get' : 'release']);
            }
            public function isResultSet(mixed $r): bool { return is_object($r); }
            /** @return array<string, ?string> */
            public function fetchArray(mixed $r): array
            {
                $get = $r instanceof \ArrayObject && 'get' === $r[0];
                if ($this->throwIn === 'fetch' && $get) {
                    throw new \RuntimeException('fetch');
                }
                return ['answer' => $get ? $this->answer : '1'];
            }
            public function freeRecordSet(mixed $r): void
            {
                if ($this->throwIn === 'free' && $r instanceof \ArrayObject && 'get' === $r[0]) {
                    throw new \RuntimeException('free');
                }
            }
        };
        $handler = new class ($db) {
            public function __construct(public object $db) {}
            public function getGroupIds(): array { return []; }
            public function getObjects(): array { return []; }
            public function deleteByModule(): bool { return true; }
            public function addRight(): bool { return true; }
        };
        $ran = false;

        $run = (new CoreGroupPermissionGateway($handler))->withItemLock(1, 2, static function () use (&$ran): string {
            $ran = true;
            return 'done';
        });

        self::assertSame($runs ? ['locked' => true, 'result' => 'done'] : ['locked' => false, 'result' => null], $run);
        self::assertSame($runs, $ran);
        $acquired = preg_grep('/GET_LOCK/', $db->sql);
        $released = preg_grep('/RELEASE_LOCK/', $db->sql);
        self::assertIsArray($acquired);
        self::assertIsArray($released);
        self::assertCount(1, $acquired);
        self::assertCount($releases, $released);
    }

    /** Release behavior: assignTitle() only assigns the template variable. */
    #[Test]
    public function assignTitleLeavesTheXoopsOptionAlone(): void
    {
        $savedTpl = $GLOBALS['xoopsTpl'] ?? null;
        $savedOption = $GLOBALS['xoopsOption'] ?? null;
        $GLOBALS['xoopsTpl'] = new class {
            /** @var array<string, mixed> */
            public array $assigned = [];

            public function assign(string $name, mixed $value): void
            {
                $this->assigned[$name] = $value;
            }
        };
        $GLOBALS['xoopsOption'] = [];
        try {
            Metagen::assignTitle('A: B');
            self::assertSame('A B', $GLOBALS['xoopsTpl']->assigned['xoops_pagetitle'] ?? null);
            self::assertSame([], $GLOBALS['xoopsOption']);
        } finally {
            $GLOBALS['xoopsTpl'] = $savedTpl;
            $GLOBALS['xoopsOption'] = $savedOption;
        }
    }
}
