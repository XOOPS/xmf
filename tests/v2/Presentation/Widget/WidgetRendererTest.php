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
use Xmf\Presentation\Widget\Event\WidgetRendered;
use Xmf\Presentation\Widget\Event\WidgetRendering;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\RenderableWidgetInterface;
use Xmf\Presentation\Widget\RenderedWidget;
use Xmf\Presentation\Widget\TemplateResolver;
use Xmf\Presentation\Widget\VisibilityChecker;
use Xmf\Presentation\Widget\WidgetAssetDef;
use Xmf\Presentation\Widget\WidgetCacheInterface;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetInterface;
use Xmf\Presentation\Widget\WidgetRegistry;
use Xmf\Presentation\Widget\WidgetRenderer;
use Xmf\Presentation\Widget\WidgetVariantDef;
use Xmf\Test\Fixtures\ConcreteTestWidget;
use Xmf\Testing\FakeEventBus;

#[CoversClass(WidgetRenderer::class)]
final class WidgetRendererTest extends TestCase
{
    private Container $container;
    private WidgetRegistry $registry;
    private TemplateResolver $templateResolver;

    protected function setUp(): void
    {
        $this->container = Container::getInstance();
        $this->registry = new WidgetRegistry($this->container);
        $this->templateResolver = new TemplateResolver();
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeDefinition(
        string $name = 'test-widget',
        string $title = 'Test Widget',
        string $category = 'content',
        ?int $cacheTtl = null,
        ?string $template = null,
        ?string $class = null,
        ?PropSchema $schema = null,
        array $variants = [],
        array $assets = [],
        array $cacheTags = [],
        array $visibilityGroups = [],
        bool $isLazy = false,
        string $lazyPlaceholder = '<div class="widget-loading"></div>',
        bool $lazyNoscriptFallback = true,
    ): WidgetDefinition {
        return new WidgetDefinition(
            name: $name,
            title: $title,
            category: $category,
            cacheTtl: $cacheTtl,
            template: $template,
            description: '',
            class: $class,
            manifestPath: null,
            dataProviderClass: null,
            schema: $schema ?? new PropSchema(),
            variants: $variants,
            assets: $assets,
            cacheTags: $cacheTags,
            visibilityGroups: $visibilityGroups,
            isLazy: $isLazy,
            lazyPlaceholder: $lazyPlaceholder,
            lazyNoscriptFallback: $lazyNoscriptFallback,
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

    /**
     * Create a simple in-memory WidgetCacheInterface implementation.
     */
    private function makeInMemoryCache(): InMemoryCacheForTest
    {
        return new InMemoryCacheForTest();
    }

    // -----------------------------------------------------------------------
    // 1. Happy path -- renders a widget with template engine
    // -----------------------------------------------------------------------

    #[Test]
    public function happyPathRendersWidgetWithTemplateEngine(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'happy-widget',
            title: 'Happy Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/happy.tpl',
            schema: $schema,
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('happy-widget');

        self::assertInstanceOf(RenderedWidget::class, $result);
        self::assertSame('<div>Happy Widget</div>', $result->html);
    }

    // -----------------------------------------------------------------------
    // 2. No template engine, RenderableWidget -- renderHtml() called
    // -----------------------------------------------------------------------

    #[Test]
    public function renderableWidgetFallsBackToRenderHtml(): void
    {
        $widget = new class implements RenderableWidgetInterface {
            public function name(): string
            {
                return 'renderable-widget';
            }

            public function title(): string
            {
                return 'Renderable';
            }

            public function category(): string
            {
                return 'test';
            }

            public function propSchema(): PropSchema
            {
                return new PropSchema();
            }

            /** @return array<string, mixed> */
            public function props(): array
            {
                return [];
            }

            /** @return array<string, mixed> */
            public function getData(): array
            {
                return ['message' => 'hello'];
            }

            public function isVisible(): bool
            {
                return true;
            }

            /** @param array<string, mixed>|null $precomputedData */
            public function toViewModel(?array $precomputedData = null): array
            {
                return $precomputedData ?? $this->getData();
            }

            /** @param array<string, mixed> $data */
            public function renderHtml(array $data): string
            {
                return '<span>rendered:' . ($data['message'] ?? '') . '</span>';
            }
        };

        // We need a registry that creates this specific widget.
        // Use a manifest-based definition (no class) so we can test via manifest path.
        // Actually, we need to test with the RenderableWidgetInterface, so let's use
        // a class-based approach. We'll create a named subclass.
        // Simpler: register a def with no template, so template resolves to null.
        // Then the widget must be RenderableWidgetInterface.

        // We can't easily inject this anonymous widget through the registry,
        // so let's create a concrete renderable fixture and register it.
        $renderableClass = RenderableTestWidgetForRendererTest::class;
        $def = $this->makeDefinition(
            name: 'renderable-test',
            title: 'Renderable Test',
            class: $renderableClass,
            template: null, // no template -- forces renderHtml path
        );
        $this->registry->register($def);

        // No template engine provided
        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
        );

        $result = $renderer->render('renderable-test');

        self::assertStringContainsString('renderHtml-output', $result->html);
    }

    // -----------------------------------------------------------------------
    // 3. Visibility check fails -- returns empty RenderedWidget
    // -----------------------------------------------------------------------

    #[Test]
    public function visibilityCheckFailsReturnsEmptyRenderedWidget(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'hidden-widget',
            class: ConcreteTestWidget::class,
            schema: $schema,
            visibilityGroups: [1, 2], // requires group 1 or 2
        );
        $this->registry->register($def);

        // Group resolver returns group 99 -- not in the visibility groups
        $visibilityChecker = new VisibilityChecker(
            groupResolver: static fn(): array => [99],
        );

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            visibilityChecker: $visibilityChecker,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('hidden-widget');

        self::assertSame('', $result->html);
    }

    // -----------------------------------------------------------------------
    // 4. Cache hit -- second render returns cached result
    // -----------------------------------------------------------------------

    #[Test]
    public function cacheHitReturnsCachedResultWithoutCallingGetDataAgain(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'cached-widget',
            title: 'Cached',
            class: ConcreteTestWidget::class,
            template: 'widgets/cached.tpl',
            schema: $schema,
            cacheTtl: 300,
        );
        $this->registry->register($def);

        $cache = $this->makeInMemoryCache();
        $callCount = 0;
        $engine = static function (string $tpl, array $data) use (&$callCount): string {
            $callCount++;
            return '<div>rendered-' . $callCount . '</div>';
        };

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            cache: $cache,

            templateEngine: $engine,
        );

        $first = $renderer->render('cached-widget');
        self::assertSame('<div>rendered-1</div>', $first->html);
        self::assertSame(1, $callCount);

        // Second render should hit cache
        $second = $renderer->render('cached-widget');
        self::assertSame('<div>rendered-1</div>', $second->html);
        self::assertSame(1, $callCount); // engine not called again
    }

    // -----------------------------------------------------------------------
    // 5. Cache miss then store -- first render stores in cache with TTL
    // -----------------------------------------------------------------------

    #[Test]
    public function cacheMissStoresResultWithTtl(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'store-widget',
            title: 'Store',
            class: ConcreteTestWidget::class,
            template: 'widgets/store.tpl',
            schema: $schema,
            cacheTtl: 600,
        );
        $this->registry->register($def);

        $cache = $this->makeInMemoryCache();

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            cache: $cache,

            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('store-widget');

        // Verify the cache now has the entry
        self::assertNotEmpty($cache->getStoredKeys());

        $storedKey = $cache->getStoredKeys()[0];
        self::assertSame(600, $cache->getTtl($storedKey));

        $cachedResult = $cache->get($storedKey);
        self::assertInstanceOf(RenderedWidget::class, $cachedResult);
    }

    // -----------------------------------------------------------------------
    // 6. Cache tags applied -- cache.tag() called for each WidgetCacheTag
    // -----------------------------------------------------------------------

    #[Test]
    public function cacheTagsAreAppliedForEachCacheTag(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'tagged-widget',
            title: 'Tagged',
            class: ConcreteTestWidget::class,
            template: 'widgets/tagged.tpl',
            schema: $schema,
            cacheTtl: 120,
            cacheTags: ['articles', 'sidebar'],
        );
        $this->registry->register($def);

        $cache = $this->makeInMemoryCache();

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            cache: $cache,

            templateEngine: $this->simpleTemplateEngine(),
        );

        $renderer->render('tagged-widget');

        $storedKey = $cache->getStoredKeys()[0];
        $tags = $cache->getTagsForKey($storedKey);
        self::assertContains('articles', $tags);
        self::assertContains('sidebar', $tags);
        self::assertCount(2, $tags);
    }

    // -----------------------------------------------------------------------
    // 7. WidgetRendering event fires
    // -----------------------------------------------------------------------

    #[Test]
    public function widgetRenderingEventIsDispatched(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'event-widget',
            title: 'Event Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/event.tpl',
            schema: $schema,
        );
        $this->registry->register($def);

        $eventBus = new FakeEventBus();

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            eventBus: $eventBus,

            templateEngine: $this->simpleTemplateEngine(),
        );

        $renderer->render('event-widget');

        self::assertTrue($eventBus->wasDispatched(WidgetRendering::class));
        $events = $eventBus->getDispatchedOfType(WidgetRendering::class);
        self::assertCount(1, $events);
        self::assertSame('event-widget', $events[0]->definition->name);
        self::assertInstanceOf(\Xmf\Presentation\Widget\PropBag::class, $events[0]->props);
    }

    // -----------------------------------------------------------------------
    // 8. WidgetRendered event fires with renderTimeMs > 0
    // -----------------------------------------------------------------------

    #[Test]
    public function widgetRenderedEventIsDispatchedWithPositiveRenderTime(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'timed-widget',
            title: 'Timed Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/timed.tpl',
            schema: $schema,
        );
        $this->registry->register($def);

        $eventBus = new FakeEventBus();

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            eventBus: $eventBus,

            templateEngine: $this->simpleTemplateEngine(),
        );

        $renderer->render('timed-widget');

        self::assertTrue($eventBus->wasDispatched(WidgetRendered::class));
        $events = $eventBus->getDispatchedOfType(WidgetRendered::class);
        self::assertCount(1, $events);
        self::assertGreaterThan(0.0, $events[0]->renderTimeMs);
        self::assertSame('timed-widget', $events[0]->source->name());
    }

    // -----------------------------------------------------------------------
    // 9. getData() throws -- returns empty RenderedWidget
    // -----------------------------------------------------------------------

    #[Test]
    public function getDataThrowsReturnsEmptyRenderedWidgetWithoutPropagation(): void
    {
        $throwingClass = ThrowingTestWidgetForRendererTest::class;
        $def = $this->makeDefinition(
            name: 'throwing-widget',
            title: 'Throwing',
            class: $throwingClass,
            template: 'widgets/throw.tpl',
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        // Must NOT throw
        $result = $renderer->render('throwing-widget');

        self::assertSame('', $result->html);
    }

    // -----------------------------------------------------------------------
    // 10. getData() throws dispatches event with -1.0 renderTimeMs
    // -----------------------------------------------------------------------

    #[Test]
    public function getDataThrowsDispatchesEventWithNegativeRenderTime(): void
    {
        $throwingClass = ThrowingTestWidgetForRendererTest::class;
        $def = $this->makeDefinition(
            name: 'throw-event-widget',
            title: 'Throw Event',
            class: $throwingClass,
            template: 'widgets/throw-event.tpl',
        );
        $this->registry->register($def);

        $eventBus = new FakeEventBus();

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            eventBus: $eventBus,

            templateEngine: $this->simpleTemplateEngine(),
        );

        $renderer->render('throw-event-widget');

        self::assertTrue($eventBus->wasDispatched(WidgetRendered::class));
        $events = $eventBus->getDispatchedOfType(WidgetRendered::class);
        self::assertCount(1, $events);
        self::assertSame(-1.0, $events[0]->renderTimeMs);
    }

    // -----------------------------------------------------------------------
    // 11. Unknown widget name -- returns empty RenderedWidget
    // -----------------------------------------------------------------------

    #[Test]
    public function unknownWidgetNameReturnsEmptyRenderedWidget(): void
    {
        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
        );

        $result = $renderer->render('nonexistent-widget');

        self::assertSame('', $result->html);
        self::assertSame([], $result->css);
        self::assertSame([], $result->js);
    }

    // -----------------------------------------------------------------------
    // 12. All optional deps null -- renders successfully
    // -----------------------------------------------------------------------

    #[Test]
    public function allOptionalDepsNullRendersSuccessfully(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'minimal-widget',
            title: 'Minimal',
            class: ConcreteTestWidget::class,
            schema: $schema,
        );
        $this->registry->register($def);

        // No eventBus, no cache, no visibilityChecker, no templateEngine
        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
        );

        $result = $renderer->render('minimal-widget');

        // No template and not RenderableWidgetInterface -> empty html
        self::assertSame('', $result->html);
        self::assertInstanceOf(RenderedWidget::class, $result);
    }

    // -----------------------------------------------------------------------
    // 13. Variant selection -- passes variant to template resolver
    // -----------------------------------------------------------------------

    #[Test]
    public function variantSelectionPassesVariantToTemplateResolver(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'variant-widget',
            title: 'Variant Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/variant-base.tpl',
            schema: $schema,
            variants: [
                new WidgetVariantDef(name: 'compact', template: 'widgets/variant-compact.tpl'),
                new WidgetVariantDef(name: 'full', template: 'widgets/variant-full.tpl'),
            ],
        );
        $this->registry->register($def);

        // Template engine that returns the template path so we can verify it
        $engine = static fn(string $tpl, array $data): string => 'template:' . $tpl;

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,

            templateEngine: $engine,
        );

        $result = $renderer->render('variant-widget', variant: 'compact');

        self::assertSame('template:widgets/variant-compact.tpl', $result->html);
    }

    // -----------------------------------------------------------------------
    // 14. Asset collection -- result contains CSS/JS from widget definition
    // -----------------------------------------------------------------------

    #[Test]
    public function assetCollectionIncludesCssAndJsFromDefinition(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'asset-widget',
            title: 'Asset Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/asset.tpl',
            schema: $schema,
            assets: [
                new WidgetAssetDef(css: 'widget.css', js: 'widget.js'),
                new WidgetAssetDef(css: 'extra.css', js: '', position: 'head'),
            ],
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,

            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('asset-widget');

        self::assertContains('widget.css', $result->css);
        self::assertContains('extra.css', $result->css);
        self::assertContains('widget.js', $result->js);
    }
    // -----------------------------------------------------------------------
    // 15. Pre-render prop mutation works -- listeners modify props, widget sees them
    // -----------------------------------------------------------------------

    #[Test]
    public function preRenderPropMutationAffectsWidgetData(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'mutate-widget',
            title: 'Original Title',
            class: ConcreteTestWidget::class,
            template: 'widgets/mutate.tpl',
            schema: $schema,
        );
        $this->registry->register($def);

        $provider = new \Xmf\Event\ListenerProvider();
        $provider->addListener(WidgetRendering::class, static function (WidgetRendering $event): void {
            $event->props->set('limit', 42);
        });
        $eventBus = new \Xmf\Event\EventBus($provider);

        $engine = static fn(string $tpl, array $data): string =>
            'limit=' . ($data['limit'] ?? 'missing');

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            eventBus: $eventBus,
            templateEngine: $engine,
        );

        $result = $renderer->render('mutate-widget', ['limit' => 5]);
        self::assertSame('limit=42', $result->html);
    }

    // -----------------------------------------------------------------------
    // 16. Assets don't leak between renders
    // -----------------------------------------------------------------------

    #[Test]
    public function assetsDontLeakBetweenRenders(): void
    {
        $schemaA = PropSchema::fromClass(ConcreteTestWidget::class);
        $defA = $this->makeDefinition(
            name: 'widget-a',
            title: 'A',
            class: ConcreteTestWidget::class,
            template: 'widgets/a.tpl',
            schema: $schemaA,
            assets: [new WidgetAssetDef(css: 'a.css')],
        );
        $defB = $this->makeDefinition(
            name: 'widget-b',
            title: 'B',
            class: ConcreteTestWidget::class,
            template: 'widgets/b.tpl',
            schema: $schemaA,
            assets: [new WidgetAssetDef(css: 'b.css')],
        );
        $this->registry->register($defA);
        $this->registry->register($defB);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $resultA = $renderer->render('widget-a');
        $resultB = $renderer->render('widget-b');

        self::assertSame(['a.css'], $resultA->css);
        self::assertSame(['b.css'], $resultB->css); // must NOT contain a.css
    }

    // -----------------------------------------------------------------------
    // 17. Template engine exception doesn't propagate
    // -----------------------------------------------------------------------

    #[Test]
    public function templateEngineExceptionReturnsSafeEmpty(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'tpl-throw-widget',
            title: 'TplThrow',
            class: ConcreteTestWidget::class,
            template: 'widgets/tpl-throw.tpl',
            schema: $schema,
        );
        $this->registry->register($def);

        $throwingEngine = static fn(string $tpl, array $data): string =>
            throw new \RuntimeException('Template render failed');

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $throwingEngine,
        );

        // Must NOT throw
        $result = $renderer->render('tpl-throw-widget');
        self::assertSame('', $result->html);
    }

    // -----------------------------------------------------------------------
    // 18. Variant default props are merged
    // -----------------------------------------------------------------------

    #[Test]
    public function variantDefaultPropsAreMerged(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'variant-defaults-widget',
            title: 'Variant Defaults',
            class: ConcreteTestWidget::class,
            template: 'widgets/vd-base.tpl',
            schema: $schema,
            variants: [
                new WidgetVariantDef(
                    name: 'big',
                    template: 'widgets/vd-big.tpl',
                    defaultProps: ['limit' => 99],
                ),
            ],
        );
        $this->registry->register($def);

        $engine = static fn(string $tpl, array $data): string =>
            'limit=' . ($data['limit'] ?? 'missing');

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $engine,
        );

        // Without variant: default limit from #[Prop] = 5
        $base = $renderer->render('variant-defaults-widget');
        self::assertSame('limit=5', $base->html);

        // With variant 'big': variant default limit = 99
        $big = $renderer->render('variant-defaults-widget', variant: 'big');
        self::assertSame('limit=99', $big->html);

        // With variant 'big' + explicit override: caller wins
        $override = $renderer->render('variant-defaults-widget', props: ['limit' => 7], variant: 'big');
        self::assertSame('limit=7', $override->html);
    }

    // -----------------------------------------------------------------------
    // 19. Lazy widget returns placeholder HTML with data attributes
    // -----------------------------------------------------------------------

    #[Test]
    public function lazyWidgetReturnsPlaceholderWithDataAttributes(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'lazy-widget',
            title: 'Lazy Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/lazy.tpl',
            schema: $schema,
            isLazy: true,
            lazyNoscriptFallback: false,
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('lazy-widget', ['limit' => 10]);

        self::assertStringContainsString('data-widget="lazy-widget"', $result->html);
        self::assertStringContainsString('data-props="', $result->html);
    }

    // -----------------------------------------------------------------------
    // 20. Lazy widget HTML contains xmf-widget-lazy class
    // -----------------------------------------------------------------------

    #[Test]
    public function lazyWidgetHtmlContainsLazyClass(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'lazy-class-widget',
            title: 'Lazy Class Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/lazy-class.tpl',
            schema: $schema,
            isLazy: true,
            lazyNoscriptFallback: false,
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('lazy-class-widget');

        self::assertStringContainsString('class="xmf-widget-lazy"', $result->html);
    }

    // -----------------------------------------------------------------------
    // 21. Lazy widget includes xmf-widget-loader.js in JS assets
    // -----------------------------------------------------------------------

    #[Test]
    public function lazyWidgetIncludesLoaderJsInAssets(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'lazy-js-widget',
            title: 'Lazy JS Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/lazy-js.tpl',
            schema: $schema,
            isLazy: true,
            lazyNoscriptFallback: false,
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('lazy-js-widget');

        self::assertContains('xmf-widget-loader.js', $result->js);
        self::assertSame([], $result->css);
    }

    // -----------------------------------------------------------------------
    // 22. noscriptFallback=true includes <noscript> with rendered content
    // -----------------------------------------------------------------------

    #[Test]
    public function noscriptFallbackTrueIncludesNoscriptWithRenderedContent(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'noscript-widget',
            title: 'Noscript Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/noscript.tpl',
            schema: $schema,
            isLazy: true,
            lazyNoscriptFallback: true,
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('noscript-widget');

        self::assertStringContainsString('<noscript>', $result->html);
        self::assertStringContainsString('</noscript>', $result->html);
        // The noscript fallback should contain the eagerly-rendered content
        self::assertStringContainsString('<noscript><div>Noscript Widget</div></noscript>', $result->html);
    }

    // -----------------------------------------------------------------------
    // 23. noscriptFallback=false does NOT include <noscript> tag
    // -----------------------------------------------------------------------

    #[Test]
    public function noscriptFallbackFalseDoesNotIncludeNoscriptTag(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'no-noscript-widget',
            title: 'No Noscript Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/no-noscript.tpl',
            schema: $schema,
            isLazy: true,
            lazyNoscriptFallback: false,
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('no-noscript-widget');

        self::assertStringNotContainsString('<noscript>', $result->html);
    }

    // -----------------------------------------------------------------------
    // 24. Non-lazy widget renders normally (no regression)
    // -----------------------------------------------------------------------

    #[Test]
    public function nonLazyWidgetRendersNormally(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'eager-widget',
            title: 'Eager Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/eager.tpl',
            schema: $schema,
            isLazy: false,
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('eager-widget');

        self::assertSame('<div>Eager Widget</div>', $result->html);
        self::assertStringNotContainsString('xmf-widget-lazy', $result->html);
        self::assertNotContains('xmf-widget-loader.js', $result->js);
    }

    // -----------------------------------------------------------------------
    // 25. Lazy widget with variant includes data-variant attribute
    // -----------------------------------------------------------------------

    #[Test]
    public function lazyWidgetWithVariantIncludesDataVariantAttribute(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'lazy-variant-widget',
            title: 'Lazy Variant Widget',
            class: ConcreteTestWidget::class,
            template: 'widgets/lazy-variant.tpl',
            schema: $schema,
            isLazy: true,
            lazyNoscriptFallback: false,
            variants: [
                new WidgetVariantDef(name: 'compact', template: 'widgets/lazy-compact.tpl'),
            ],
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('lazy-variant-widget', variant: 'compact');

        self::assertStringContainsString('data-variant="compact"', $result->html);
    }

    // -----------------------------------------------------------------------
    // 26. Lazy widget without variant omits data-variant attribute
    // -----------------------------------------------------------------------

    #[Test]
    public function lazyWidgetWithoutVariantOmitsDataVariantAttribute(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'lazy-no-variant-widget',
            title: 'Lazy No Variant',
            class: ConcreteTestWidget::class,
            template: 'widgets/lazy-no-variant.tpl',
            schema: $schema,
            isLazy: true,
            lazyNoscriptFallback: false,
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('lazy-no-variant-widget');

        self::assertStringNotContainsString('data-variant', $result->html);
    }

    // -----------------------------------------------------------------------
    // 27. Lazy widget uses custom placeholder from definition
    // -----------------------------------------------------------------------

    #[Test]
    public function lazyWidgetUsesCustomPlaceholder(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $customPlaceholder = '<div class="custom-spinner">Loading...</div>';
        $def = $this->makeDefinition(
            name: 'lazy-custom-widget',
            title: 'Lazy Custom',
            class: ConcreteTestWidget::class,
            template: 'widgets/lazy-custom.tpl',
            schema: $schema,
            isLazy: true,
            lazyPlaceholder: $customPlaceholder,
            lazyNoscriptFallback: false,
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('lazy-custom-widget');

        self::assertStringContainsString($customPlaceholder, $result->html);
    }

    // -----------------------------------------------------------------------
    // 28. Lazy widget meta includes lazy=true
    // -----------------------------------------------------------------------

    #[Test]
    public function lazyWidgetMetaIncludesLazyTrue(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'lazy-meta-widget',
            title: 'Lazy Meta',
            class: ConcreteTestWidget::class,
            template: 'widgets/lazy-meta.tpl',
            schema: $schema,
            isLazy: true,
            lazyNoscriptFallback: false,
        );
        $this->registry->register($def);

        $renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $this->templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );

        $result = $renderer->render('lazy-meta-widget');

        self::assertTrue($result->meta['lazy']);
        self::assertSame('lazy-meta-widget', $result->meta['name']);
    }
}

// ---------------------------------------------------------------------------
// Test fixtures (local to this test file)
// ---------------------------------------------------------------------------

/**
 * Widget that implements RenderableWidgetInterface for testing the renderHtml fallback.
 *
 * @internal Test fixture only
 */
final class RenderableTestWidgetForRendererTest implements RenderableWidgetInterface
{
    /** @param array<string, mixed> $props */
    public function __construct(
        private readonly WidgetDefinition $definition,
        private readonly array $props = [],
    ) {
    }

    public function name(): string
    {
        return $this->definition->name;
    }

    public function title(): string
    {
        return $this->definition->title;
    }

    public function category(): string
    {
        return $this->definition->category;
    }

    public function propSchema(): PropSchema
    {
        return $this->definition->propSchema();
    }

    /** @return array<string, mixed> */
    public function props(): array
    {
        return $this->props;
    }

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return ['key' => 'value'];
    }

    public function isVisible(): bool
    {
        return true;
    }

    /**
     * @param array<string, mixed>|null $precomputedData
     * @return array<string, mixed>
     */
    public function toViewModel(?array $precomputedData = null): array
    {
        return $precomputedData ?? $this->getData();
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        return '<p>renderHtml-output</p>';
    }
}

/**
 * Widget that always throws from getData() for error-handling tests.
 *
 * @internal Test fixture only
 */
final class ThrowingTestWidgetForRendererTest implements WidgetInterface
{
    /** @param array<string, mixed> $props */
    public function __construct(
        private readonly WidgetDefinition $definition,
        private readonly array $props = [],
    ) {
    }

    public function name(): string
    {
        return $this->definition->name;
    }

    public function title(): string
    {
        return $this->definition->title;
    }

    public function category(): string
    {
        return $this->definition->category;
    }

    public function propSchema(): PropSchema
    {
        return $this->definition->propSchema();
    }

    /** @return array<string, mixed> */
    public function props(): array
    {
        return $this->props;
    }

    /** @return array<string, mixed> */
    public function getData(): array
    {
        throw new \RuntimeException('Widget data retrieval failed');
    }

    public function isVisible(): bool
    {
        return true;
    }

    /**
     * @param array<string, mixed>|null $precomputedData
     * @return array<string, mixed>
     */
    public function toViewModel(?array $precomputedData = null): array
    {
        return $precomputedData ?? [];
    }
}

/**
 * Simple in-memory implementation of WidgetCacheInterface for testing.
 *
 * @internal Test fixture only
 */
final class InMemoryCacheForTest implements WidgetCacheInterface
{
    /** @var array<string, mixed> */
    private array $store = [];

    /** @var array<string, int|null> */
    private array $ttls = [];

    /** @var array<string, list<string>> */
    private array $tags = [];

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->store[$key] ?? $default;
    }

    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        $this->store[$key] = $value;
        $this->ttls[$key] = $ttl;
        return true;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->store);
    }

    public function tag(string $key, string $tag): void
    {
        $this->tags[$key][] = $tag;
    }

    public function invalidateTag(string $tag): void
    {
        foreach ($this->tags as $key => $keyTags) {
            if (in_array($tag, $keyTags, true)) {
                unset($this->store[$key], $this->ttls[$key], $this->tags[$key]);
            }
        }
    }

    /** @return list<string> */
    public function getStoredKeys(): array
    {
        return array_keys($this->store);
    }

    public function getTtl(string $key): ?int
    {
        return $this->ttls[$key] ?? null;
    }

    /** @return list<string> */
    public function getTagsForKey(string $key): array
    {
        return $this->tags[$key] ?? [];
    }
}
