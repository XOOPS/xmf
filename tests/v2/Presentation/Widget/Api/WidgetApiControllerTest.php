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

namespace Xmf\Test\Presentation\Widget\Api;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Presentation\Widget\Api\WidgetApiController;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\TemplateResolver;
use Xmf\Presentation\Widget\WidgetAreaManager;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetRegistry;
use Xmf\Presentation\Widget\WidgetRenderer;
use Xmf\Presentation\Widget\WidgetVariantDef;
use Xmf\Test\Fixtures\ConcreteTestWidget;

#[CoversClass(WidgetApiController::class)]
final class WidgetApiControllerTest extends TestCase
{
    private WidgetRegistry $registry;
    private WidgetRenderer $renderer;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $this->registry = new WidgetRegistry($container);
        $templateResolver = new TemplateResolver();
        $this->renderer = new WidgetRenderer(
            registry: $this->registry,
            templateResolver: $templateResolver,
            templateEngine: $this->simpleTemplateEngine(),
        );
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeDefinition(
        string $name,
        string $title = 'Test Widget',
        string $category = 'content',
        string $description = 'A test widget',
        ?int $cacheTtl = null,
        bool $apiEnabled = false,
        array $variants = [],
    ): WidgetDefinition {
        return new WidgetDefinition(
            name: $name,
            title: $title,
            category: $category,
            cacheTtl: $cacheTtl,
            template: 'widgets/test.tpl',
            description: $description,
            class: ConcreteTestWidget::class,
            manifestPath: null,
            dataProviderClass: null,
            schema: PropSchema::fromClass(ConcreteTestWidget::class),
            variants: $variants,
            apiEnabled: $apiEnabled,
        );
    }

    /**
     * @return callable(string, array<string, mixed>): string
     */
    private function simpleTemplateEngine(): \Closure
    {
        return static fn(string $tpl, array $data): string =>
            '<div>' . ($data['widget_title'] ?? '') . '</div>';
    }

    // -----------------------------------------------------------------------
    // listWidgets()
    // -----------------------------------------------------------------------

    #[Test]
    public function listWidgetsReturnsArrayOfDefinitionsWithExpectedKeys(): void
    {
        $this->registry->register($this->makeDefinition(
            name: 'alpha',
            title: 'Alpha',
            category: 'sidebar',
            description: 'First widget',
            cacheTtl: 300,
            apiEnabled: true,
        ));
        $this->registry->register($this->makeDefinition(
            name: 'beta',
            title: 'Beta',
            category: 'content',
            description: 'Second widget',
            apiEnabled: false,
        ));

        $controller = new WidgetApiController($this->registry, $this->renderer);
        $result = $controller->listWidgets();

        self::assertCount(2, $result);

        // Verify first widget entry
        self::assertSame('alpha', $result[0]['name']);
        self::assertSame('Alpha', $result[0]['title']);
        self::assertSame('sidebar', $result[0]['category']);
        self::assertSame('First widget', $result[0]['description']);
        self::assertSame(300, $result[0]['cacheTtl']);
        self::assertTrue($result[0]['apiEnabled']);
        self::assertArrayHasKey('propCount', $result[0]);
        self::assertArrayHasKey('variantCount', $result[0]);

        // Verify second widget entry
        self::assertSame('beta', $result[1]['name']);
        self::assertFalse($result[1]['apiEnabled']);
    }

    #[Test]
    public function listWidgetsOnEmptyRegistryReturnsEmptyArray(): void
    {
        $controller = new WidgetApiController($this->registry, $this->renderer);
        $result = $controller->listWidgets();

        self::assertSame([], $result);
    }

    // -----------------------------------------------------------------------
    // getWidget()
    // -----------------------------------------------------------------------

    #[Test]
    public function getWidgetReturnsDefinitionWithPropSchema(): void
    {
        $variant = new WidgetVariantDef(name: 'compact', template: 'widgets/compact.tpl');
        $this->registry->register($this->makeDefinition(
            name: 'detail-widget',
            title: 'Detail Widget',
            category: 'content',
            description: 'Detailed view',
            cacheTtl: 600,
            apiEnabled: true,
            variants: [$variant],
        ));

        $controller = new WidgetApiController($this->registry, $this->renderer);
        $result = $controller->getWidget('detail-widget');

        self::assertNotNull($result);
        self::assertSame('detail-widget', $result['name']);
        self::assertSame('Detail Widget', $result['title']);
        self::assertSame('content', $result['category']);
        self::assertSame('Detailed view', $result['description']);
        self::assertSame(600, $result['cacheTtl']);
        self::assertTrue($result['apiEnabled']);
        self::assertIsArray($result['propSchema']);
        self::assertCount(1, $result['variants']);
        self::assertSame('compact', $result['variants'][0]['name']);
        self::assertSame('widgets/compact.tpl', $result['variants'][0]['template']);
    }

    #[Test]
    public function getWidgetReturnsNullForUnknownName(): void
    {
        $controller = new WidgetApiController($this->registry, $this->renderer);
        $result = $controller->getWidget('nonexistent');

        self::assertNull($result);
    }

    // -----------------------------------------------------------------------
    // renderWidget()
    // -----------------------------------------------------------------------

    #[Test]
    public function renderWidgetWithApiEnabledReturnsHtmlAssetsAndMeta(): void
    {
        $this->registry->register($this->makeDefinition(
            name: 'api-widget',
            title: 'API Widget',
            apiEnabled: true,
        ));

        $controller = new WidgetApiController($this->registry, $this->renderer);
        $result = $controller->renderWidget('api-widget');

        self::assertArrayHasKey('html', $result);
        self::assertArrayHasKey('assets', $result);
        self::assertArrayHasKey('meta', $result);
        self::assertArrayHasKey('css', $result['assets']);
        self::assertArrayHasKey('js', $result['assets']);
        self::assertStringContainsString('<div>', $result['html']);
    }

    #[Test]
    public function renderWidgetWithApiDisabledReturnsError403(): void
    {
        $this->registry->register($this->makeDefinition(
            name: 'private-widget',
            title: 'Private Widget',
            apiEnabled: false,
        ));

        $controller = new WidgetApiController($this->registry, $this->renderer);
        $result = $controller->renderWidget('private-widget');

        self::assertSame('Widget not available via API', $result['error']);
        self::assertSame(403, $result['status']);
    }

    #[Test]
    public function renderWidgetWithUnknownNameReturnsError404(): void
    {
        $controller = new WidgetApiController($this->registry, $this->renderer);
        $result = $controller->renderWidget('nonexistent');

        self::assertSame('Widget not found', $result['error']);
        self::assertSame(404, $result['status']);
    }

    // -----------------------------------------------------------------------
    // renderArea()
    // -----------------------------------------------------------------------

    #[Test]
    public function renderAreaRendersAreaHtml(): void
    {
        $this->registry->register($this->makeDefinition(
            name: 'area-widget',
            title: 'Area Widget',
        ));

        $areaManager = new WidgetAreaManager($this->renderer);
        $areaManager->place('sidebar', 'area-widget');

        $controller = new WidgetApiController($this->registry, $this->renderer, $areaManager);
        $result = $controller->renderArea('sidebar');

        self::assertArrayHasKey('html', $result);
        self::assertArrayHasKey('assets', $result);
        self::assertArrayHasKey('meta', $result);
        self::assertStringContainsString('<div>', $result['html']);
    }

    #[Test]
    public function renderAreaReturns503WhenAreaManagerIsNull(): void
    {
        $controller = new WidgetApiController($this->registry, $this->renderer);
        $result = $controller->renderArea('sidebar');

        self::assertSame('Widget areas not configured', $result['error']);
        self::assertSame(503, $result['status']);
    }
}
