<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Metagen;

/**
 * Pins that Metagen::assignTitle() strips ":", "(" and ")" from a title,
 * because it runs the keyword cleaner purifyText(). Kept as it is on purpose: changing it
 * changes the title of every module page that uses it. Planned default change: XMF 2.0 /
 * XOOPS 4.0. When that lands, this test is updated in the same change.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
#[CoversClass(Metagen::class)]
final class MetagenAssignTitlePunctuationTest extends TestCase
{
    private mixed $savedTpl = null;

    private mixed $savedOption = null;

    /** @var array<string, mixed> */
    public static array $assigned = [];

    protected function setUp(): void
    {
        $this->savedTpl    = $GLOBALS['xoopsTpl'] ?? null;
        $this->savedOption = $GLOBALS['xoopsOption'] ?? null;
        self::$assigned    = [];
        $GLOBALS['xoopsTpl'] = new class {
            /** Record the title assigned by Metagen. */
            public function assign(string $name, mixed $value): void
            {
                MetagenAssignTitlePunctuationTest::$assigned[$name] = $value;
            }
        };
    }

    protected function tearDown(): void
    {
        $GLOBALS['xoopsTpl']    = $this->savedTpl;
        $GLOBALS['xoopsOption'] = $this->savedOption;
    }

    /**
     * Subclasses can localize the truncation marker.
     *
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError if the custom marker is ignored
     */
    #[Test]
    public function descriptionUsesTheSubclassMarker(): void
    {
        $custom = new class extends Metagen {
            public const ELLIPSIS = '***';
        };
        self::assertSame('one***', $custom::generateDescription('one two', 2));
    }

    private static function title(string $title): string
    {
        Metagen::assignTitle($title);

        return (string) self::$assigned['xoops_pagetitle'];
    }

    #[Test]
    public function colonAndParenthesesAreStripped(): void
    {
        self::assertSame('Search Results café', self::title('Search Results: café'));
        self::assertSame('Page 2', self::title('Page (2)'));
        self::assertSame('News Archive 2026', self::title('News: Archive (2026)'));
    }

    #[Test]
    public function otherCharactersAreKept(): void
    {
        self::assertSame("Tom's Café, Paris.", self::title("Tom's Café, Paris."));
    }

    #[Test]
    public function theXoopsOptionIsLeftAlone(): void
    {
        $GLOBALS['xoopsOption'] = [];
        self::assertSame('A B', self::title('A: B'));
        self::assertSame([], $GLOBALS['xoopsOption']);
    }
}
