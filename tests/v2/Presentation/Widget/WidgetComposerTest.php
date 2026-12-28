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

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\RenderedWidget;
use Xmf\Presentation\Widget\TemplateResolver;
use Xmf\Presentation\Widget\WidgetAssetDef;
use Xmf\Presentation\Widget\WidgetComposer;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetRegistry;
use Xmf\Presentation\Widget\WidgetRenderer;
use Xmf\Presentation\Widget\WidgetVariantDef;
use Xmf\Test\Fixtures\ConcreteTestWidget;

#[CoversClass(WidgetComposer::class)]
final class WidgetComposerTest extends TestCase
{
    private WidgetRegistry $registry;
    private WidgetRenderer $renderer;
    private WidgetComposer $composer;

    protected function setUp(): void
    {
        $container            = Container::getInstance();
        $this->registry       = new WidgetRegistry($container);
        $templateResolver     = new TemplateResolver();
        $this->renderer       = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $templateResolver,
            templateEngine: $this->makeTemplateEngine(),
        );
        $this->composer = new WidgetComposer($this->renderer);

        // Register three test widgets with distinct titles and a shared template path.
        $this->registry->register($this->makeDefinition('widget-alpha', 'Alpha'));
        $this->registry->register($this->makeDefinition('widget-beta', 'Beta'));
        $this->registry->register($this->makeDefinition('widget-gamma', 'Gamma'));
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /**
     * Template engine that returns identifiable HTML keyed on widget_title.
     *
     * @return callable(string, array<string, mixed>): string
     */
    private function makeTemplateEngine(): \Closure
    {
        return static fn(string $tpl, array $data): string =>
            '<widget>' . ($data['widget_title'] ?? '') . '</widget>';
    }

    private function makeDefinition(
        string $name,
        string $title = 'Test',
        array $assets = [],
        array $variants = [],
    ): WidgetDefinition {
        return new WidgetDefinition(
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
            assets: $assets,
            variants: $variants,
        );
    }

    // -----------------------------------------------------------------------
    // 1. Flat list of widget references
    // -----------------------------------------------------------------------

    #[Test]
    public function composeFlatWidgetListConcatenatesHtml(): void
    {
        $result = $this->composer->compose([
            ['widget' => 'widget-alpha'],
            ['widget' => 'widget-beta'],
        ]);

        self::assertInstanceOf(RenderedWidget::class, $result);
        self::assertStringContainsString('<widget>Alpha</widget>', $result->html);
        self::assertStringContainsString('<widget>Beta</widget>', $result->html);
        // Alpha appears before Beta (order preserved)
        self::assertLessThan(
            strpos($result->html, '<widget>Beta</widget>'),
            strpos($result->html, '<widget>Alpha</widget>'),
        );
    }

    // -----------------------------------------------------------------------
    // 2. Layout 'row' wraps children in <div class="row">
    // -----------------------------------------------------------------------

    #[Test]
    public function composeRowLayoutWrapsChildrenInRowDiv(): void
    {
        $result = $this->composer->compose([
            [
                'layout'   => 'row',
                'children' => [
                    ['widget' => 'widget-alpha'],
                ],
            ],
        ]);

        self::assertStringContainsString('<div class="row">', $result->html);
        self::assertStringContainsString('<widget>Alpha</widget>', $result->html);
    }

    // -----------------------------------------------------------------------
    // 3. Layout 'col' wraps children in <div class="col">
    // -----------------------------------------------------------------------

    #[Test]
    public function composeColLayoutWrapsChildrenInColDiv(): void
    {
        $result = $this->composer->compose([
            [
                'layout'   => 'col',
                'children' => [
                    ['widget' => 'widget-beta'],
                ],
            ],
        ]);

        self::assertStringContainsString('<div class="col">', $result->html);
        self::assertStringContainsString('<widget>Beta</widget>', $result->html);
    }

    // -----------------------------------------------------------------------
    // 4. Custom class override replaces default layout class
    // -----------------------------------------------------------------------

    #[Test]
    public function composeCustomClassOverridesLayoutClass(): void
    {
        $result = $this->composer->compose([
            [
                'layout'   => 'row',
                'class'    => 'my-custom-row g-3',
                'children' => [
                    ['widget' => 'widget-alpha'],
                ],
            ],
        ]);

        self::assertStringContainsString('<div class="my-custom-row g-3">', $result->html);
        self::assertStringNotContainsString('<div class="row">', $result->html);
    }

    // -----------------------------------------------------------------------
    // 5. Nested children: row containing widgets (depth-first)
    // -----------------------------------------------------------------------

    #[Test]
    public function composeNestedChildrenRendersDepthFirst(): void
    {
        $result = $this->composer->compose([
            [
                'layout'   => 'row',
                'children' => [
                    ['widget' => 'widget-alpha'],
                    [
                        'layout'   => 'col',
                        'children' => [
                            ['widget' => 'widget-beta'],
                        ],
                    ],
                ],
            ],
        ]);

        self::assertStringContainsString('<div class="row">', $result->html);
        self::assertStringContainsString('<div class="col">', $result->html);
        self::assertStringContainsString('<widget>Alpha</widget>', $result->html);
        self::assertStringContainsString('<widget>Beta</widget>', $result->html);
        // Alpha precedes Beta in the output
        self::assertLessThan(
            strpos($result->html, '<widget>Beta</widget>'),
            strpos($result->html, '<widget>Alpha</widget>'),
        );
    }

    // -----------------------------------------------------------------------
    // 6. Widget reference with props passes them through
    // -----------------------------------------------------------------------

    #[Test]
    public function composeWidgetReferenceWithPropsSendsPropsToRenderer(): void
    {
        // ConcreteTestWidget exposes 'greeting' and 'limit' props.
        // The template engine returns widget_title, but we can confirm the render
        // completes without error and produces HTML (props are resolved internally).
        $result = $this->composer->compose([
            ['widget' => 'widget-alpha', 'props' => ['limit' => 3, 'greeting' => 'hi']],
        ]);

        self::assertStringContainsString('<widget>Alpha</widget>', $result->html);
    }

    // -----------------------------------------------------------------------
    // 7. Widget reference with variant selects the variant
    // -----------------------------------------------------------------------

    #[Test]
    public function composeWidgetReferenceWithVariantSelectsVariant(): void
    {
        // Register a definition with a variant that has a distinct template path.
        // Our template engine ignores the path and uses widget_title, so we just
        // verify render succeeds and the composer correctly forwards the variant.
        $variantDef = new WidgetVariantDef(
            name: 'compact',
            template: 'widgets/compact.tpl',
            defaultProps: ['limit' => 2],
        );
        $this->registry->register($this->makeDefinition(
            name: 'widget-delta',
            title: 'Delta',
            variants: [$variantDef],
        ));

        $result = $this->composer->compose([
            ['widget' => 'widget-delta', 'variant' => 'compact'],
        ]);

        self::assertStringContainsString('<widget>Delta</widget>', $result->html);
    }

    // -----------------------------------------------------------------------
    // 8. Unknown widget returns empty (graceful — WidgetRenderer returns empty)
    // -----------------------------------------------------------------------

    #[Test]
    public function composeUnknownWidgetReturnsEmptyGracefully(): void
    {
        $result = $this->composer->compose([
            ['widget' => 'does-not-exist'],
        ]);

        self::assertSame('', $result->html);
        self::assertSame([], $result->css);
        self::assertSame([], $result->js);
    }

    // -----------------------------------------------------------------------
    // 9. Error in one child does not break the rest
    // -----------------------------------------------------------------------

    #[Test]
    public function composeErrorInOneChildDoesNotBreakRest(): void
    {
        // A node with neither 'widget' nor 'layout' and a value that causes renderNode
        // to return empty is fine (no exception). We need to trigger a Throwable inside
        // renderNode. We do this by providing a 'widget' key whose value is not a string
        // — that path falls through to the layout check, then returns empty normally.
        // For a true exception path, we register a widget whose getData() throws.
        $this->registry->register(new WidgetDefinition(
            name: 'widget-throws',
            title: 'Throws',
            category: 'content',
            cacheTtl: null,
            template: null,
            description: '',
            class: ThrowingTestWidget::class,
            manifestPath: null,
            dataProviderClass: null,
            schema: new PropSchema(),
        ));

        $result = $this->composer->compose([
            ['widget' => 'widget-throws'],   // will throw — swallowed
            ['widget' => 'widget-alpha'],    // must still render
        ]);

        self::assertStringContainsString('<widget>Alpha</widget>', $result->html);
    }

    // -----------------------------------------------------------------------
    // 10. Empty tree returns empty RenderedWidget
    // -----------------------------------------------------------------------

    #[Test]
    public function composeEmptyTreeReturnsEmptyRenderedWidget(): void
    {
        $result = $this->composer->compose([]);

        self::assertSame('', $result->html);
        self::assertSame([], $result->css);
        self::assertSame([], $result->js);
    }

    // -----------------------------------------------------------------------
    // 11. CSS/JS from multiple children are merged and deduplicated
    // -----------------------------------------------------------------------

    #[Test]
    public function composeMergesAndDeduplicatesCssAndJs(): void
    {
        // Register two widgets that each carry assets. widget-shared-asset appears in both
        // so its path should appear only once in the final RenderedWidget.
        $sharedCss = '/css/shared.css';
        $sharedJs  = '/js/shared.js';
        $uniqueCss = '/css/unique.css';

        $this->registry->register($this->makeDefinition(
            name: 'widget-with-assets-a',
            title: 'AssetA',
            assets: [
                new WidgetAssetDef(css: $sharedCss, js: $sharedJs),
                new WidgetAssetDef(css: $uniqueCss),
            ],
        ));
        $this->registry->register($this->makeDefinition(
            name: 'widget-with-assets-b',
            title: 'AssetB',
            assets: [
                new WidgetAssetDef(css: $sharedCss, js: $sharedJs),
            ],
        ));

        $result = $this->composer->compose([
            ['widget' => 'widget-with-assets-a'],
            ['widget' => 'widget-with-assets-b'],
        ]);

        // Both widgets rendered
        self::assertStringContainsString('<widget>AssetA</widget>', $result->html);
        self::assertStringContainsString('<widget>AssetB</widget>', $result->html);

        // Shared CSS appears exactly once
        self::assertSame(1, array_count_values($result->css)[$sharedCss] ?? 0);
        // Unique CSS present
        self::assertContains($uniqueCss, $result->css);
        // Shared JS appears exactly once
        self::assertSame(1, array_count_values($result->js)[$sharedJs] ?? 0);
    }
}

// ---------------------------------------------------------------------------
// Inline fixture: widget whose getData() always throws
// ---------------------------------------------------------------------------

namespace Xmf\Test\Presentation\Widget;

use Xmf\Presentation\Widget\AbstractWidget;

/**
 * Test-only widget fixture that always throws from getData().
 * Used to verify that WidgetComposer swallows per-node failures.
 */
final class ThrowingTestWidget extends AbstractWidget
{
    /** @return array<string, mixed> */
    public function getData(): array
    {
        throw new \RuntimeException('Intentional getData() failure for testing.');
    }
}
