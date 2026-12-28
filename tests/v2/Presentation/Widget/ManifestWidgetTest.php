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
use Xmf\Presentation\Widget\AbstractWidget;
use Xmf\Presentation\Widget\DataProviderInterface;
use Xmf\Presentation\Widget\ManifestWidget;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Test\Fixtures\ConcreteTestWidget;

#[CoversClass(ManifestWidget::class)]
#[CoversClass(AbstractWidget::class)]
final class ManifestWidgetTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeDefinition(
        string $name = 'test-widget',
        string $title = 'Test Widget',
        string $category = 'content',
        ?PropSchema $schema = null,
    ): WidgetDefinition {
        return new WidgetDefinition(
            name: $name,
            title: $title,
            category: $category,
            cacheTtl: null,
            template: null,
            description: '',
            class: null,
            manifestPath: null,
            dataProviderClass: null,
            schema: $schema ?? new PropSchema(),
        );
    }

    // -----------------------------------------------------------------------
    // AbstractWidget tests (via ConcreteTestWidget)
    // -----------------------------------------------------------------------

    #[Test]
    public function abstractWidgetHydratesPropAnnotatedProperties(): void
    {
        $schema     = PropSchema::fromClass(ConcreteTestWidget::class);
        $definition = $this->makeDefinition(schema: $schema);

        $widget = new ConcreteTestWidget($definition, ['limit' => 12, 'greeting' => 'world']);

        // Access via getData() which returns $this->limit internally
        $data = $widget->getData();
        self::assertSame(12, $data['limit']);
    }

    #[Test]
    public function abstractWidgetHydratesDefaultPropValueWhenNoOverride(): void
    {
        $schema     = PropSchema::fromClass(ConcreteTestWidget::class);
        $definition = $this->makeDefinition(schema: $schema);

        $widget = new ConcreteTestWidget($definition, []);

        // default for 'limit' is 5 per #[Prop(type: 'int', default: 5)]
        $data = $widget->getData();
        self::assertSame(5, $data['limit']);
    }

    #[Test]
    public function abstractWidgetNameDelegatesToDefinition(): void
    {
        $definition = $this->makeDefinition(name: 'my-widget');
        $widget     = new ConcreteTestWidget($definition);

        self::assertSame('my-widget', $widget->name());
    }

    #[Test]
    public function abstractWidgetTitleDelegatesToDefinition(): void
    {
        $definition = $this->makeDefinition(title: 'My Widget Title');
        $widget     = new ConcreteTestWidget($definition);

        self::assertSame('My Widget Title', $widget->title());
    }

    #[Test]
    public function abstractWidgetCategoryDelegatesToDefinition(): void
    {
        $definition = $this->makeDefinition(category: 'sidebar');
        $widget     = new ConcreteTestWidget($definition);

        self::assertSame('sidebar', $widget->category());
    }

    #[Test]
    public function abstractWidgetPropsReturnsResolvedProps(): void
    {
        $schema     = PropSchema::fromClass(ConcreteTestWidget::class);
        $definition = $this->makeDefinition(schema: $schema);

        $widget = new ConcreteTestWidget($definition, ['limit' => 7]);

        $props = $widget->props();
        self::assertSame(7, $props['limit']);
        self::assertSame('hello', $props['greeting']);
    }

    #[Test]
    public function abstractWidgetPropSchemaReturnsSameAsDefinition(): void
    {
        $schema     = PropSchema::fromClass(ConcreteTestWidget::class);
        $definition = $this->makeDefinition(schema: $schema);
        $widget     = new ConcreteTestWidget($definition);

        self::assertSame($schema, $widget->propSchema());
    }

    #[Test]
    public function abstractWidgetIsVisibleReturnsTrueByDefault(): void
    {
        $definition = $this->makeDefinition();
        $widget     = new ConcreteTestWidget($definition);

        self::assertTrue($widget->isVisible());
    }

    #[Test]
    public function abstractWidgetToViewModelMergesGetDataWithWidgetMetadata(): void
    {
        $schema     = PropSchema::fromClass(ConcreteTestWidget::class);
        $definition = $this->makeDefinition(name: 'my-widget', title: 'My Widget', schema: $schema);
        $widget     = new ConcreteTestWidget($definition, ['limit' => 3]);

        $viewModel = $widget->toViewModel();

        // getData() returns ['items' => ['a', 'b', 'c'], 'limit' => 3]
        self::assertSame(['a', 'b', 'c'], $viewModel['items']);
        self::assertSame(3, $viewModel['limit']);
        self::assertSame('my-widget', $viewModel['widget_name']);
        self::assertSame('My Widget', $viewModel['widget_title']);
        self::assertArrayHasKey('widget_props', $viewModel);
    }

    #[Test]
    public function abstractWidgetToViewModelWithPrecomputedDataSkipsGetData(): void
    {
        $definition    = $this->makeDefinition(name: 'skip-widget', title: 'Skip Widget');
        $widget        = new ConcreteTestWidget($definition);
        $precomputed   = ['custom_key' => 'custom_value', 'count' => 42];

        $viewModel = $widget->toViewModel($precomputed);

        self::assertSame('custom_value', $viewModel['custom_key']);
        self::assertSame(42, $viewModel['count']);
        self::assertSame('skip-widget', $viewModel['widget_name']);
        self::assertSame('Skip Widget', $viewModel['widget_title']);
        // getData() would have returned items — confirm it was NOT called
        self::assertArrayNotHasKey('items', $viewModel);
    }

    // -----------------------------------------------------------------------
    // ManifestWidget tests
    // -----------------------------------------------------------------------

    #[Test]
    public function manifestWidgetConstructorStoresDefinitionAndProps(): void
    {
        $definition = $this->makeDefinition(name: 'manifest-widget', title: 'Manifest Widget');
        $props      = ['limit' => 10, 'label' => 'Welcome'];

        $widget = new ManifestWidget($definition, $props);

        self::assertSame('manifest-widget', $widget->name());
        self::assertSame('Manifest Widget', $widget->title());
        self::assertSame($props, $widget->props());
    }

    #[Test]
    public function manifestWidgetGetDataWithNoProviderReturnsResolvedProps(): void
    {
        $definition = $this->makeDefinition();
        $props      = ['foo' => 'bar', 'count' => 5];

        $widget = new ManifestWidget($definition, $props);

        self::assertSame($props, $widget->getData());
    }

    #[Test]
    public function manifestWidgetGetDataCallsProviderWhenSet(): void
    {
        $definition   = $this->makeDefinition();
        $props        = ['limit' => 3];
        $providerData = ['items' => ['x', 'y', 'z']];

        $provider = $this->createMock(DataProviderInterface::class);
        $provider->expects(self::once())
            ->method('getData')
            ->with($props)
            ->willReturn($providerData);

        $widget = new ManifestWidget($definition, $props, $provider);

        self::assertSame($providerData, $widget->getData());
    }

    #[Test]
    public function manifestWidgetNameDelegatesToDefinition(): void
    {
        $definition = $this->makeDefinition(name: 'manifest-test');
        $widget     = new ManifestWidget($definition, []);

        self::assertSame('manifest-test', $widget->name());
    }

    #[Test]
    public function manifestWidgetTitleDelegatesToDefinition(): void
    {
        $definition = $this->makeDefinition(title: 'Manifest Title');
        $widget     = new ManifestWidget($definition, []);

        self::assertSame('Manifest Title', $widget->title());
    }

    #[Test]
    public function manifestWidgetCategoryDelegatesToDefinition(): void
    {
        $definition = $this->makeDefinition(category: 'footer');
        $widget     = new ManifestWidget($definition, []);

        self::assertSame('footer', $widget->category());
    }

    #[Test]
    public function manifestWidgetPropSchemaReturnsSameAsDefinition(): void
    {
        $schema     = new PropSchema();
        $definition = $this->makeDefinition(schema: $schema);
        $widget     = new ManifestWidget($definition, []);

        self::assertSame($schema, $widget->propSchema());
    }

    #[Test]
    public function manifestWidgetIsVisibleReturnsTrue(): void
    {
        $definition = $this->makeDefinition();
        $widget     = new ManifestWidget($definition, []);

        self::assertTrue($widget->isVisible());
    }

    #[Test]
    public function manifestWidgetToViewModelIncludesWidgetMetadataKeys(): void
    {
        $definition = $this->makeDefinition(name: 'footer-widget', title: 'Footer Widget');
        $props      = ['col' => 3];

        $widget    = new ManifestWidget($definition, $props);
        $viewModel = $widget->toViewModel();

        self::assertSame('footer-widget', $viewModel['widget_name']);
        self::assertSame('Footer Widget', $viewModel['widget_title']);
        self::assertSame($props, $viewModel['widget_props']);
        self::assertSame(3, $viewModel['col']);
    }

    #[Test]
    public function manifestWidgetToViewModelWithPrecomputedDataUsesItInsteadOfGetData(): void
    {
        $definition  = $this->makeDefinition(name: 'pre-widget', title: 'Pre Widget');
        $props       = ['limit' => 5];
        $precomputed = ['result' => 'precomputed'];

        // Provider would be called via getData() but must NOT be called
        $provider = $this->createMock(DataProviderInterface::class);
        $provider->expects(self::never())->method('getData');

        $widget    = new ManifestWidget($definition, $props, $provider);
        $viewModel = $widget->toViewModel($precomputed);

        self::assertSame('precomputed', $viewModel['result']);
        self::assertSame('pre-widget', $viewModel['widget_name']);
        self::assertSame('Pre Widget', $viewModel['widget_title']);
    }
}
