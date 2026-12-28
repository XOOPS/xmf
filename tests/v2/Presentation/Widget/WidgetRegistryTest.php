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
use Xmf\Presentation\Widget\Event\WidgetRegistered;
use Xmf\Presentation\Widget\ManifestWidget;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetInterface;
use Xmf\Presentation\Widget\WidgetRegistry;
use Xmf\Test\Fixtures\ConcreteTestWidget;
use Xmf\Test\Fixtures\DiscoverableTestWidget;
use Xmf\Testing\FakeEventBus;

#[CoversClass(WidgetRegistry::class)]
final class WidgetRegistryTest extends TestCase
{
    private Container $container;
    private WidgetRegistry $registry;

    protected function setUp(): void
    {
        $this->container = Container::getInstance();
        $this->registry  = new WidgetRegistry($this->container);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeDefinition(
        string $name = 'test-widget',
        string $title = 'Test Widget',
        string $category = 'content',
        ?string $class = null,
        ?string $manifestPath = null,
        ?string $dataProviderClass = null,
        ?PropSchema $schema = null,
    ): WidgetDefinition {
        return new WidgetDefinition(
            name: $name,
            title: $title,
            category: $category,
            cacheTtl: null,
            template: null,
            description: '',
            class: $class,
            manifestPath: $manifestPath,
            dataProviderClass: $dataProviderClass,
            schema: $schema ?? new PropSchema(),
        );
    }

    // -----------------------------------------------------------------------
    // register() + has()
    // -----------------------------------------------------------------------

    #[Test]
    public function registerStoresDefinitionAndHasReturnsTrue(): void
    {
        $def = $this->makeDefinition(name: 'my-widget');

        $this->registry->register($def);

        self::assertTrue($this->registry->has('my-widget'));
    }

    // -----------------------------------------------------------------------
    // definition()
    // -----------------------------------------------------------------------

    #[Test]
    public function definitionReturnsStoredDefinition(): void
    {
        $def = $this->makeDefinition(name: 'lookup-widget');
        $this->registry->register($def);

        $result = $this->registry->definition('lookup-widget');

        self::assertSame($def, $result);
    }

    #[Test]
    public function definitionReturnsNullForUnknownName(): void
    {
        self::assertNull($this->registry->definition('nonexistent'));
    }

    // -----------------------------------------------------------------------
    // unregister()
    // -----------------------------------------------------------------------

    #[Test]
    public function unregisterRemovesDefinitionAndHasReturnsFalse(): void
    {
        $def = $this->makeDefinition(name: 'removable');
        $this->registry->register($def);

        self::assertTrue($this->registry->has('removable'));

        $this->registry->unregister('removable');

        self::assertFalse($this->registry->has('removable'));
        self::assertNull($this->registry->definition('removable'));
    }

    // -----------------------------------------------------------------------
    // names()
    // -----------------------------------------------------------------------

    #[Test]
    public function namesReturnsAllRegisteredNames(): void
    {
        $this->registry->register($this->makeDefinition(name: 'alpha'));
        $this->registry->register($this->makeDefinition(name: 'beta'));
        $this->registry->register($this->makeDefinition(name: 'gamma'));

        $names = $this->registry->names();

        self::assertCount(3, $names);
        self::assertContains('alpha', $names);
        self::assertContains('beta', $names);
        self::assertContains('gamma', $names);
    }

    // -----------------------------------------------------------------------
    // byCategory()
    // -----------------------------------------------------------------------

    #[Test]
    public function byCategoryGroupsDefinitionsByCategory(): void
    {
        $this->registry->register($this->makeDefinition(name: 'w1', category: 'layout'));
        $this->registry->register($this->makeDefinition(name: 'w2', category: 'content'));
        $this->registry->register($this->makeDefinition(name: 'w3', category: 'layout'));

        $grouped = $this->registry->byCategory();

        self::assertArrayHasKey('layout', $grouped);
        self::assertArrayHasKey('content', $grouped);
        self::assertCount(2, $grouped['layout']);
        self::assertCount(1, $grouped['content']);
    }

    // -----------------------------------------------------------------------
    // all()
    // -----------------------------------------------------------------------

    #[Test]
    public function allReturnsFullDefinitionsMap(): void
    {
        $def1 = $this->makeDefinition(name: 'first');
        $def2 = $this->makeDefinition(name: 'second');
        $this->registry->register($def1);
        $this->registry->register($def2);

        $all = $this->registry->all();

        self::assertCount(2, $all);
        self::assertArrayHasKey('first', $all);
        self::assertArrayHasKey('second', $all);
        self::assertSame($def1, $all['first']);
        self::assertSame($def2, $all['second']);
    }

    // -----------------------------------------------------------------------
    // create() — class-based widget
    // -----------------------------------------------------------------------

    #[Test]
    public function createClassBasedWidgetInstantiatesWithDefinitionAndProps(): void
    {
        $schema = PropSchema::fromClass(ConcreteTestWidget::class);
        $def = $this->makeDefinition(
            name: 'class-widget',
            class: ConcreteTestWidget::class,
            schema: $schema,
        );
        $this->registry->register($def);

        $widget = $this->registry->create('class-widget', ['limit' => 20]);

        self::assertInstanceOf(ConcreteTestWidget::class, $widget);
        self::assertInstanceOf(WidgetInterface::class, $widget);
        self::assertSame('class-widget', $widget->name());
        self::assertSame(20, $widget->props()['limit']);
    }

    // -----------------------------------------------------------------------
    // create() — manifest-based widget
    // -----------------------------------------------------------------------

    #[Test]
    public function createManifestBasedWidgetReturnsManifestWidget(): void
    {
        $def = $this->makeDefinition(
            name: 'manifest-widget',
            manifestPath: '/some/path/widget.json',
        );
        $this->registry->register($def);

        $widget = $this->registry->create('manifest-widget');

        self::assertInstanceOf(ManifestWidget::class, $widget);
        self::assertSame('manifest-widget', $widget->name());
    }

    // -----------------------------------------------------------------------
    // create() — unknown name throws
    // -----------------------------------------------------------------------

    #[Test]
    public function createThrowsRuntimeExceptionForUnknownName(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Widget 'unknown' is not registered.");

        $this->registry->create('unknown');
    }

    // -----------------------------------------------------------------------
    // discoverManifests()
    // -----------------------------------------------------------------------

    #[Test]
    public function discoverManifestsRegistersFromWidgetJsonFiles(): void
    {
        $fixturesDir = \dirname(__DIR__, 3) . '/fixtures/widgets';

        $this->registry->discoverManifests($fixturesDir);

        self::assertTrue($this->registry->has('test:hero'));
        self::assertTrue($this->registry->has('test:xbb-button'));

        $heroDef = $this->registry->definition('test:hero');
        self::assertNotNull($heroDef);
        self::assertSame('Hero Banner', $heroDef->title);
        self::assertSame('layout', $heroDef->category);
    }

    // -----------------------------------------------------------------------
    // register() dispatches WidgetRegistered event
    // -----------------------------------------------------------------------

    #[Test]
    public function registerDispatchesWidgetRegisteredEventWhenEventBusAvailable(): void
    {
        $eventBus = new FakeEventBus();
        $registry = new WidgetRegistry($this->container, $eventBus);

        $def = $this->makeDefinition(name: 'event-widget');
        $registry->register($def);

        self::assertTrue($eventBus->wasDispatched(WidgetRegistered::class));
        self::assertSame(1, $eventBus->dispatchCount(WidgetRegistered::class));

        $events = $eventBus->getDispatchedOfType(WidgetRegistered::class);
        self::assertSame($def, $events[0]->definition);
    }

    #[Test]
    public function registerDoesNotFailWhenEventBusIsNull(): void
    {
        $registry = new WidgetRegistry($this->container, null);
        $def = $this->makeDefinition(name: 'no-event-widget');

        // Must not throw
        $registry->register($def);

        self::assertTrue($registry->has('no-event-widget'));
    }

    // -----------------------------------------------------------------------
    // discoverClasses()
    // -----------------------------------------------------------------------

    #[Test]
    public function discoverClassesFindsWidgetAttributedClassesInDirectory(): void
    {
        $fixturesDir = \dirname(__DIR__, 3) . '/fixtures';

        $this->registry->discoverClasses($fixturesDir);

        // DiscoverableTestWidget has #[Widget(name: 'test:discoverable')]
        self::assertTrue($this->registry->has('test:discoverable'));

        $def = $this->registry->definition('test:discoverable');
        self::assertNotNull($def);
        self::assertSame('Discoverable Widget', $def->title);
        self::assertSame('test', $def->category);
        self::assertSame(DiscoverableTestWidget::class, $def->class);
        self::assertTrue($def->isClassBased());
        self::assertFalse($def->isManifestBased());
    }

    #[Test]
    public function discoverClassesDoesNothingForNonExistentDirectory(): void
    {
        $this->registry->discoverClasses('/nonexistent/path/that/does/not/exist');

        self::assertSame([], $this->registry->all());
    }

    // -----------------------------------------------------------------------
    // create() after discoverClasses() — end-to-end
    // -----------------------------------------------------------------------

    #[Test]
    public function createWorksForDiscoveredClassWidget(): void
    {
        $fixturesDir = \dirname(__DIR__, 3) . '/fixtures';
        $this->registry->discoverClasses($fixturesDir);

        $widget = $this->registry->create('test:discoverable', ['limit' => 25, 'label' => 'custom']);

        self::assertInstanceOf(DiscoverableTestWidget::class, $widget);
        self::assertSame(25, $widget->getData()['limit']);
        self::assertSame('custom', $widget->getData()['label']);
    }

    // -----------------------------------------------------------------------
    // Edge cases
    // -----------------------------------------------------------------------

    #[Test]
    public function registerOverwritesPreviousDefinitionWithSameName(): void
    {
        $def1 = $this->makeDefinition(name: 'overwrite', title: 'First');
        $def2 = $this->makeDefinition(name: 'overwrite', title: 'Second');

        $this->registry->register($def1);
        $this->registry->register($def2);

        self::assertSame('Second', $this->registry->definition('overwrite')?->title);
        self::assertCount(1, $this->registry->all());
    }

    #[Test]
    public function unregisterIsIdempotentForUnknownName(): void
    {
        // Must not throw
        $this->registry->unregister('does-not-exist');

        self::assertFalse($this->registry->has('does-not-exist'));
    }

    #[Test]
    public function namesReturnsEmptyListWhenNoRegistrations(): void
    {
        self::assertSame([], $this->registry->names());
    }

    #[Test]
    public function byCategoryReturnsEmptyArrayWhenNoRegistrations(): void
    {
        self::assertSame([], $this->registry->byCategory());
    }
}
