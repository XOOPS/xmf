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

namespace Xmf\Test\Presentation\Widget\Shortcode;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\RenderedWidget;
use Xmf\Presentation\Widget\Shortcode\WidgetShortcodeHandler;
use Xmf\Presentation\Widget\TemplateResolver;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetRegistry;
use Xmf\Presentation\Widget\WidgetRenderer;
use Xmf\Shortcode\ShortcodeEngine;
use Xmf\Test\Fixtures\ConcreteTestWidget;

#[CoversClass(WidgetShortcodeHandler::class)]
final class WidgetShortcodeHandlerTest extends TestCase
{
    private WidgetRegistry $registry;
    private ShortcodeEngine $engine;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $this->registry = new WidgetRegistry($container);
        $this->engine = new ShortcodeEngine();
    }

    /**
     * Build a WidgetShortcodeHandler with a template engine that captures data.
     *
     * @param (callable(string, array<string, mixed>): string)|null $templateEngine
     */
    private function buildHandler(?callable $templateEngine = null): WidgetShortcodeHandler
    {
        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: new TemplateResolver(),
            templateEngine: $templateEngine,
        );

        $handler = new WidgetShortcodeHandler($renderer, $this->registry);
        $handler->register($this->engine);

        return $handler;
    }

    private function registerWidget(string $name, string $title = 'Test Widget'): void
    {
        $def = new WidgetDefinition(
            name: $name,
            title: $title,
            category: 'content',
            cacheTtl: null,
            template: 'widgets/test.tpl',
            description: '',
            class: ConcreteTestWidget::class,
            manifestPath: null,
            dataProviderClass: null,
            schema: PropSchema::fromClass(ConcreteTestWidget::class),
        );
        $this->registry->register($def);
    }

    // -----------------------------------------------------------------------
    // 1. Registered handler renders known widget
    // -----------------------------------------------------------------------

    #[Test]
    public function rendersKnownWidget(): void
    {
        $this->registerWidget('test-widget', 'Test Widget');
        $this->buildHandler(
            static fn(string $tpl, array $data): string =>
                '<widget>' . ($data['widget_title'] ?? '') . '</widget>',
        );

        $result = $this->engine->process('[xmf name="test-widget" /]');

        self::assertSame('<widget>Test Widget</widget>', $result);
    }

    // -----------------------------------------------------------------------
    // 2. Props are passed to renderer
    // -----------------------------------------------------------------------

    #[Test]
    public function propsArePassedToRenderer(): void
    {
        $this->registerWidget('test-widget');
        $capturedProps = [];

        $this->buildHandler(
            static function (string $tpl, array $data) use (&$capturedProps): string {
                $capturedProps = $data['widget_props'] ?? [];
                return '<widget>rendered</widget>';
            },
        );

        $result = $this->engine->process('[xmf name="test-widget" limit="5" /]');

        self::assertSame('<widget>rendered</widget>', $result);
        self::assertArrayHasKey('limit', $capturedProps);
        // PropSchema coerces '5' to int via #[Prop(type: 'int')]
        self::assertSame(5, $capturedProps['limit']);
    }

    // -----------------------------------------------------------------------
    // 3. Variant is extracted and passed separately
    // -----------------------------------------------------------------------

    #[Test]
    public function variantIsExtractedAndPassedSeparately(): void
    {
        $this->registerWidget('test-widget');
        $capturedProps = [];

        $this->buildHandler(
            static function (string $tpl, array $data) use (&$capturedProps): string {
                $capturedProps = $data['widget_props'] ?? [];
                return '<widget>rendered</widget>';
            },
        );

        $this->engine->process('[xmf name="test-widget" variant="grid" /]');

        // variant should NOT be in props — it's extracted and passed as a separate argument
        self::assertArrayNotHasKey('variant', $capturedProps);
    }

    // -----------------------------------------------------------------------
    // 4. Unknown widget name preserves shortcode text
    // -----------------------------------------------------------------------

    #[Test]
    public function unknownWidgetPreservesShortcodeText(): void
    {
        $this->buildHandler();

        $result = $this->engine->process('[xmf name="unknown-widget" /]');

        // Should contain the reconstructed shortcode with name parameter
        self::assertStringContainsString('xmf', $result);
        self::assertStringContainsString('unknown-widget', $result);
    }

    // -----------------------------------------------------------------------
    // 5. Known widget rendering empty replaces shortcode with empty string
    // -----------------------------------------------------------------------

    #[Test]
    public function knownWidgetRenderingEmptyReplacesWithEmptyString(): void
    {
        $this->registerWidget('empty-widget');
        $this->buildHandler(
            static fn(string $tpl, array $data): string => '',
        );

        $result = $this->engine->process('Before [xmf name="empty-widget" /] After');

        self::assertSame('Before  After', $result);
    }

    // -----------------------------------------------------------------------
    // 6. Enclosing content is passed as 'content' prop
    // -----------------------------------------------------------------------

    #[Test]
    public function enclosingContentIsPassedAsContentProp(): void
    {
        $this->registerWidget('content-widget');
        $capturedProps = [];

        $this->buildHandler(
            static function (string $tpl, array $data) use (&$capturedProps): string {
                $capturedProps = $data['widget_props'] ?? [];
                return '<widget>rendered</widget>';
            },
        );

        $this->engine->process('[xmf name="content-widget"]Hello World[/xmf]');

        self::assertArrayHasKey('content', $capturedProps);
        self::assertSame('Hello World', $capturedProps['content']);
    }

    // -----------------------------------------------------------------------
    // 7. Missing name parameter handled gracefully
    // -----------------------------------------------------------------------

    #[Test]
    public function missingNameParameterPreservesShortcode(): void
    {
        $this->buildHandler();

        $result = $this->engine->process('[xmf limit="5" /]');

        // Should contain reconstructed shortcode
        self::assertStringContainsString('xmf', $result);
        self::assertStringContainsString('limit', $result);
    }

    // -----------------------------------------------------------------------
    // 8. Multiple widgets in content are all rendered
    // -----------------------------------------------------------------------

    #[Test]
    public function multipleWidgetsAreAllRendered(): void
    {
        $this->registerWidget('widget-a', 'Widget A');
        $this->registerWidget('widget-b', 'Widget B');

        $this->buildHandler(
            static fn(string $tpl, array $data): string =>
                '<w>' . ($data['widget_title'] ?? '') . '</w>',
        );

        $result = $this->engine->process('[xmf name="widget-a" /] and [xmf name="widget-b" /]');

        self::assertSame('<w>Widget A</w> and <w>Widget B</w>', $result);
    }

    // -----------------------------------------------------------------------
    // 9. Mixed content with widgets preserves surrounding text
    // -----------------------------------------------------------------------

    #[Test]
    public function mixedContentPreservesSurroundingText(): void
    {
        $this->registerWidget('inline');
        $this->buildHandler(
            static fn(string $tpl, array $data): string => '<span>WIDGET</span>',
        );

        $result = $this->engine->process('<p>Before</p>[xmf name="inline" /]<p>After</p>');

        self::assertSame('<p>Before</p><span>WIDGET</span><p>After</p>', $result);
    }
}
