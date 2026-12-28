<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
*/

namespace Xmf\Test\Shortcode;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;
use Xmf\Shortcode\ShortcodeEngine;

#[CoversClass(ShortcodeEngine::class)]
final class ShortcodeEngineTest extends TestCase
{
    // -----------------------------------------------------------------------
    // 1. process() with no shortcodes returns input unchanged
    // -----------------------------------------------------------------------

    #[Test]
    public function processWithNoShortcodesReturnsInputUnchanged(): void
    {
        $engine = new ShortcodeEngine();
        $content = '<p>Hello, this is plain content with no shortcodes.</p>';

        self::assertSame($content, $engine->process($content));
    }

    // -----------------------------------------------------------------------
    // 2. addHandler() + process() replaces shortcode with handler output
    // -----------------------------------------------------------------------

    #[Test]
    public function processReplacesRegisteredShortcode(): void
    {
        $engine = new ShortcodeEngine();
        $engine->addHandler('greeting', static fn(ShortcodeInterface $s): string => 'Hello World');

        $result = $engine->process('Before [greeting /] After');

        self::assertSame('Before Hello World After', $result);
    }

    // -----------------------------------------------------------------------
    // 3. Handler receives parameters correctly
    // -----------------------------------------------------------------------

    #[Test]
    public function handlerReceivesParametersCorrectly(): void
    {
        $engine = new ShortcodeEngine();
        $engine->addHandler('widget', static function (ShortcodeInterface $s): string {
            $title = $s->getParameter('title', 'default');
            $count = $s->getParameter('count', '0');
            return "title={$title},count={$count}";
        });

        $result = $engine->process('[widget title="My Title" count="42" /]');

        self::assertSame('title=My Title,count=42', $result);
    }

    // -----------------------------------------------------------------------
    // 4. Handler receives enclosing content
    // -----------------------------------------------------------------------

    #[Test]
    public function handlerReceivesEnclosingContent(): void
    {
        $engine = new ShortcodeEngine();
        $engine->addHandler('wrap', static function (ShortcodeInterface $s): string {
            return '<div>' . $s->getContent() . '</div>';
        });

        $result = $engine->process('[wrap]inner content[/wrap]');

        self::assertSame('<div>inner content</div>', $result);
    }

    // -----------------------------------------------------------------------
    // 5. Unregistered shortcodes are left as-is (default behavior)
    // -----------------------------------------------------------------------

    #[Test]
    public function unregisteredShortcodesAreLeftAsIs(): void
    {
        $engine = new ShortcodeEngine();

        $content = 'Text [unknown param="val" /] more text';
        $result = $engine->process($content);

        // thunderer/shortcode processes content of unregistered shortcodes
        // but keeps the shortcode structure intact
        self::assertSame($content, $result);
    }

    // -----------------------------------------------------------------------
    // 6. hasHandler() returns true for registered, false for unregistered
    // -----------------------------------------------------------------------

    #[Test]
    public function hasHandlerReturnsTrueForRegistered(): void
    {
        $engine = new ShortcodeEngine();
        $engine->addHandler('registered', static fn(ShortcodeInterface $s): string => '');

        self::assertTrue($engine->hasHandler('registered'));
        self::assertFalse($engine->hasHandler('unregistered'));
    }

    // -----------------------------------------------------------------------
    // 7. Multiple handlers work independently
    // -----------------------------------------------------------------------

    #[Test]
    public function multipleHandlersWorkIndependently(): void
    {
        $engine = new ShortcodeEngine();
        $engine->addHandler('alpha', static fn(ShortcodeInterface $s): string => 'A');
        $engine->addHandler('beta', static fn(ShortcodeInterface $s): string => 'B');

        $result = $engine->process('[alpha /] and [beta /]');

        self::assertSame('A and B', $result);
    }

    // -----------------------------------------------------------------------
    // 8. setDefaultHandler() handles unregistered tags
    // -----------------------------------------------------------------------

    #[Test]
    public function setDefaultHandlerHandlesUnregisteredTags(): void
    {
        $engine = new ShortcodeEngine();
        $engine->setDefaultHandler(static fn(ShortcodeInterface $s): string =>
            '[UNKNOWN:' . $s->getName() . ']'
        );

        $result = $engine->process('[missing /]');

        self::assertSame('[UNKNOWN:missing]', $result);
    }

    // -----------------------------------------------------------------------
    // 9. Self-closing shortcode with no attributes
    // -----------------------------------------------------------------------

    #[Test]
    public function selfClosingShortcodeWithNoAttributes(): void
    {
        $engine = new ShortcodeEngine();
        $engine->addHandler('hr', static fn(ShortcodeInterface $s): string => '<hr/>');

        $result = $engine->process('Before [hr /] After');

        self::assertSame('Before <hr/> After', $result);
    }

    // -----------------------------------------------------------------------
    // 10. addHandler() is fluent (returns self)
    // -----------------------------------------------------------------------

    #[Test]
    public function addHandlerReturnsSelfForFluency(): void
    {
        $engine = new ShortcodeEngine();
        $returned = $engine->addHandler('test', static fn(ShortcodeInterface $s): string => '');

        self::assertSame($engine, $returned);
    }

    // -----------------------------------------------------------------------
    // 11. Processor is rebuilt after addHandler invalidates cache
    // -----------------------------------------------------------------------

    #[Test]
    public function processorIsRebuiltAfterNewHandler(): void
    {
        $engine = new ShortcodeEngine();

        // First process: no handler for 'late', kept as-is
        $firstResult = $engine->process('[late /]');
        self::assertSame('[late /]', $firstResult);

        // Now register a handler for 'late'
        $engine->addHandler('late', static fn(ShortcodeInterface $s): string => 'LATE');

        // Processor should rebuild and use the new handler
        $secondResult = $engine->process('[late /]');
        self::assertSame('LATE', $secondResult);
    }
}
