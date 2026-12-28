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
use Xmf\Presentation\Widget\WidgetAreaManager;
use Xmf\Presentation\Widget\WidgetAssetDef;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetPlacement;
use Xmf\Presentation\Widget\WidgetRegistry;
use Xmf\Presentation\Widget\WidgetRenderer;
use Xmf\Test\Fixtures\ConcreteTestWidget;

#[CoversClass(WidgetAreaManager::class)]
final class WidgetAreaManagerTest extends TestCase
{
    private WidgetRegistry $registry;
    private WidgetRenderer $renderer;
    private WidgetAreaManager $manager;

    protected function setUp(): void
    {
        $container              = Container::getInstance();
        $this->registry         = new WidgetRegistry($container);
        $templateResolver       = new TemplateResolver();
        $this->renderer         = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );
        $this->manager = new WidgetAreaManager($this->renderer);

        // Register a default test widget definition
        $this->registry->register($this->makeDefinition('test-widget', 'Test Widget'));
        $this->registry->register($this->makeDefinition('widget-a', 'Widget A'));
        $this->registry->register($this->makeDefinition('widget-b', 'Widget B'));
        $this->registry->register($this->makeDefinition('widget-c', 'Widget C'));
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeDefinition(
        string $name,
        string $title = 'Test Widget',
        array $assets = [],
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
        );
    }

    /**
     * Simple template engine closure for tests.
     *
     * @return callable(string, array<string, mixed>): string
     */
    private function simpleTemplateEngine(): \Closure
    {
        return static fn(string $tpl, array $data): string =>
            '<div>' . ($data['widget_title'] ?? '') . '</div>';
    }

    // -----------------------------------------------------------------------
    // 1. place() adds placement, placements() returns it
    // -----------------------------------------------------------------------

    #[Test]
    public function placeAddPlacementAndPlacementsReturnsIt(): void
    {
        $this->manager->place('sidebar', 'test-widget', 50);

        $placements = $this->manager->placements('sidebar');

        self::assertCount(1, $placements);
        self::assertInstanceOf(WidgetPlacement::class, $placements[0]);
        self::assertSame('test-widget', $placements[0]->widgetName);
        self::assertSame('sidebar', $placements[0]->areaName);
        self::assertSame(50, $placements[0]->weight);
    }

    // -----------------------------------------------------------------------
    // 2. placements() returns ordered by weight ascending
    // -----------------------------------------------------------------------

    #[Test]
    public function placementsReturnedOrderedByWeightAscending(): void
    {
        $this->manager->place('sidebar', 'widget-b', 30);
        $this->manager->place('sidebar', 'widget-a', 10);
        $this->manager->place('sidebar', 'widget-c', 20);

        $placements = $this->manager->placements('sidebar');

        self::assertCount(3, $placements);
        self::assertSame('widget-a', $placements[0]->widgetName);
        self::assertSame('widget-c', $placements[1]->widgetName);
        self::assertSame('widget-b', $placements[2]->widgetName);
    }

    // -----------------------------------------------------------------------
    // 3. remove() removes placement, placements() no longer contains it
    // -----------------------------------------------------------------------

    #[Test]
    public function removeEliminatesPlacementFromArea(): void
    {
        $this->manager->place('sidebar', 'widget-a', 10);
        $this->manager->place('sidebar', 'widget-b', 20);

        $this->manager->remove('sidebar', 'widget-a');

        $placements = $this->manager->placements('sidebar');

        self::assertCount(1, $placements);
        self::assertSame('widget-b', $placements[0]->widgetName);
    }

    #[Test]
    public function removeAllPlacementsRemovesAreaKey(): void
    {
        $this->manager->place('sidebar', 'widget-a', 10);
        $this->manager->remove('sidebar', 'widget-a');

        self::assertSame([], $this->manager->placements('sidebar'));
        self::assertNotContains('sidebar', $this->manager->areas());
    }

    #[Test]
    public function removeFromNonExistentAreaIsNoop(): void
    {
        // Should not throw
        $this->manager->remove('nonexistent', 'widget-a');
        self::assertSame([], $this->manager->placements('nonexistent'));
    }

    // -----------------------------------------------------------------------
    // 4. reorder() assigns sequential weights in given order
    // -----------------------------------------------------------------------

    #[Test]
    public function reorderAssignsSequentialWeightsInGivenOrder(): void
    {
        $this->manager->place('sidebar', 'widget-a', 100);
        $this->manager->place('sidebar', 'widget-b', 200);
        $this->manager->place('sidebar', 'widget-c', 300);

        $this->manager->reorder('sidebar', ['widget-c', 'widget-a', 'widget-b']);

        $placements = $this->manager->placements('sidebar');

        self::assertCount(3, $placements);
        self::assertSame('widget-c', $placements[0]->widgetName);
        self::assertSame(10, $placements[0]->weight);
        self::assertSame('widget-a', $placements[1]->widgetName);
        self::assertSame(20, $placements[1]->weight);
        self::assertSame('widget-b', $placements[2]->widgetName);
        self::assertSame(30, $placements[2]->weight);
    }

    #[Test]
    public function reorderOnNonExistentAreaIsNoop(): void
    {
        // Should not throw
        $this->manager->reorder('nonexistent', ['widget-a']);
        self::assertSame([], $this->manager->placements('nonexistent'));
    }

    // -----------------------------------------------------------------------
    // 5. render() calls renderer for each placement and concatenates HTML
    // -----------------------------------------------------------------------

    #[Test]
    public function renderConcatenatesHtmlFromAllPlacements(): void
    {
        $this->manager->place('main', 'widget-a', 10);
        $this->manager->place('main', 'widget-b', 20);

        $result = $this->manager->render('main');

        self::assertInstanceOf(RenderedWidget::class, $result);
        // Both widgets rendered — HTML is non-empty
        self::assertStringContainsString('Widget A', $result->html);
        self::assertStringContainsString('Widget B', $result->html);
        // They are separated by newline
        self::assertStringContainsString("\n", $result->html);
    }

    // -----------------------------------------------------------------------
    // 6. render() merges CSS/JS from all widgets (deduplicated)
    // -----------------------------------------------------------------------

    #[Test]
    public function renderMergesAndDeduplicatesCssAndJs(): void
    {
        // Register two widgets with overlapping assets
        $sharedCss = 'assets/shared.css';
        $sharedJs  = 'assets/shared.js';
        $uniqueJs  = 'assets/unique.js';

        $this->registry->register($this->makeDefinition(
            name: 'asset-widget-1',
            title: 'Asset Widget 1',
            assets: [
                new WidgetAssetDef(css: $sharedCss, js: $sharedJs),
            ],
        ));
        $this->registry->register($this->makeDefinition(
            name: 'asset-widget-2',
            title: 'Asset Widget 2',
            assets: [
                new WidgetAssetDef(css: $sharedCss, js: $uniqueJs),
            ],
        ));

        $this->manager->place('content', 'asset-widget-1', 10);
        $this->manager->place('content', 'asset-widget-2', 20);

        $result = $this->manager->render('content');

        // Shared CSS should appear exactly once
        self::assertSame([$sharedCss], $result->css);
        // JS: shared appears once, then unique once
        self::assertContains($sharedJs, $result->js);
        self::assertContains($uniqueJs, $result->js);
        self::assertCount(2, $result->js);
    }

    // -----------------------------------------------------------------------
    // 7. render() returns empty RenderedWidget for empty area
    // -----------------------------------------------------------------------

    #[Test]
    public function renderReturnsEmptyRenderedWidgetForEmptyArea(): void
    {
        $result = $this->manager->render('empty-area');

        self::assertInstanceOf(RenderedWidget::class, $result);
        self::assertSame('', $result->html);
        self::assertSame([], $result->css);
        self::assertSame([], $result->js);
    }

    // -----------------------------------------------------------------------
    // 8. render() skips widgets not in registry (graceful — renderer returns empty)
    // -----------------------------------------------------------------------

    #[Test]
    public function renderSkipsUnregisteredWidgetsGracefully(): void
    {
        // Place a widget that is NOT in the registry
        $this->manager->place('sidebar', 'nonexistent-widget', 10);
        // Place a real widget so we get something back
        $this->manager->place('sidebar', 'widget-a', 20);

        $result = $this->manager->render('sidebar');

        // Only the real widget should appear
        self::assertStringContainsString('Widget A', $result->html);
        // No exception was thrown
        self::assertInstanceOf(RenderedWidget::class, $result);
    }

    // -----------------------------------------------------------------------
    // 9. areas() returns all area names
    // -----------------------------------------------------------------------

    #[Test]
    public function areasReturnsAllAreaNames(): void
    {
        $this->manager->place('header', 'widget-a', 10);
        $this->manager->place('sidebar', 'widget-b', 10);
        $this->manager->place('footer', 'widget-c', 10);

        $areas = $this->manager->areas();

        self::assertContains('header', $areas);
        self::assertContains('sidebar', $areas);
        self::assertContains('footer', $areas);
        self::assertCount(3, $areas);
    }

    #[Test]
    public function areasIsEmptyWhenNoPlacementsExist(): void
    {
        self::assertSame([], $this->manager->areas());
    }

    // -----------------------------------------------------------------------
    // 10. Page/module filtering works in placements()
    // -----------------------------------------------------------------------

    #[Test]
    public function placementsFiltersByPageWhenPageFilterSet(): void
    {
        // Widget with page filter for 'home' only
        $this->manager->place('sidebar', 'widget-a', 10, pageFilter: 'home');
        // Widget visible on all pages (no filter)
        $this->manager->place('sidebar', 'widget-b', 20);

        $onHome    = $this->manager->placements('sidebar', page: 'home');
        $onAbout   = $this->manager->placements('sidebar', page: 'about');
        $allPages  = $this->manager->placements('sidebar');

        // widget-a restricted to 'home', widget-b unrestricted
        self::assertCount(2, $onHome);
        // widget-a excluded on 'about' (filter mismatch), widget-b included
        self::assertCount(1, $onAbout);
        self::assertSame('widget-b', $onAbout[0]->widgetName);
        // Without page context, no filtering
        self::assertCount(2, $allPages);
    }

    #[Test]
    public function placementsFiltersByModuleWhenModuleFilterSet(): void
    {
        // Widget visible only in 'news' module
        $this->manager->place('sidebar', 'widget-a', 10, moduleFilter: 'news');
        // Unrestricted widget
        $this->manager->place('sidebar', 'widget-b', 20);

        $inNews  = $this->manager->placements('sidebar', module: 'news');
        $inBlog  = $this->manager->placements('sidebar', module: 'blog');

        self::assertCount(2, $inNews);
        self::assertCount(1, $inBlog);
        self::assertSame('widget-b', $inBlog[0]->widgetName);
    }

    #[Test]
    public function renderAppliesPageModuleFiltering(): void
    {
        // widget-a: home only
        $this->manager->place('sidebar', 'widget-a', 10, pageFilter: 'home');
        // widget-b: no filter
        $this->manager->place('sidebar', 'widget-b', 20);

        $homeResult  = $this->manager->render('sidebar', page: 'home');
        $aboutResult = $this->manager->render('sidebar', page: 'about');

        self::assertStringContainsString('Widget A', $homeResult->html);
        self::assertStringContainsString('Widget B', $homeResult->html);
        self::assertStringNotContainsString('Widget A', $aboutResult->html);
        self::assertStringContainsString('Widget B', $aboutResult->html);
    }

    #[Test]
    public function renderMetaContainsAreaAndWidgetCount(): void
    {
        $this->manager->place('header', 'widget-a', 10);
        $this->manager->place('header', 'widget-b', 20);

        $result = $this->manager->render('header');

        self::assertSame('header', $result->meta['area']);
        self::assertSame(2, $result->meta['widgetCount']);
    }
}
