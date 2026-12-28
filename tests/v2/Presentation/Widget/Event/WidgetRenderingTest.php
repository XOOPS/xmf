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

namespace Xmf\Test\Presentation\Widget\Event;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Event\EventInterface;
use Xmf\Presentation\Widget\Event\WidgetRendering;
use Xmf\Presentation\Widget\PropBag;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(WidgetRendering::class)]
final class WidgetRenderingTest extends TestCase
{
    private function makeDefinition(): WidgetDefinition
    {
        return new WidgetDefinition(
            name: 'test-widget',
            title: 'Test Widget',
            category: 'content',
            cacheTtl: null,
            template: null,
            description: '',
            class: null,
            manifestPath: null,
            dataProviderClass: null,
            schema: new PropSchema(),
        );
    }

    #[Test]
    public function constructorStoresDefinition(): void
    {
        $def   = $this->makeDefinition();
        $props = new PropBag(['limit' => 5]);
        $event = new WidgetRendering($def, $props, 'grid');

        self::assertSame($def, $event->definition);
    }

    #[Test]
    public function constructorStoresPropBag(): void
    {
        $def   = $this->makeDefinition();
        $props = new PropBag(['limit' => 5]);
        $event = new WidgetRendering($def, $props, 'grid');

        self::assertSame($props, $event->props);
    }

    #[Test]
    public function constructorStoresVariant(): void
    {
        $def   = $this->makeDefinition();
        $props = new PropBag([]);
        $event = new WidgetRendering($def, $props, 'carousel');

        self::assertSame('carousel', $event->variant);
    }

    #[Test]
    public function variantCanBeNull(): void
    {
        $def   = $this->makeDefinition();
        $props = new PropBag([]);
        $event = new WidgetRendering($def, $props, null);

        self::assertNull($event->variant);
    }

    #[Test]
    public function implementsEventInterface(): void
    {
        $def   = $this->makeDefinition();
        $props = new PropBag([]);
        $event = new WidgetRendering($def, $props, null);

        self::assertInstanceOf(EventInterface::class, $event);
    }

    #[Test]
    public function propBagIsMutableViaEvent(): void
    {
        $def   = $this->makeDefinition();
        $props = new PropBag([]);
        $event = new WidgetRendering($def, $props, null);

        $event->props->set('limit', 10);

        self::assertSame(10, $event->props->get('limit'));
    }

    #[Test]
    public function propBagMutationIsReflectedOnOriginalInstance(): void
    {
        $def   = $this->makeDefinition();
        $props = new PropBag(['color' => 'blue']);
        $event = new WidgetRendering($def, $props, null);

        $event->props->set('color', 'red');

        self::assertSame('red', $props->get('color'));
    }

    #[Test]
    public function definitionNameAccessible(): void
    {
        $def   = $this->makeDefinition();
        $props = new PropBag([]);
        $event = new WidgetRendering($def, $props, null);

        self::assertSame('test-widget', $event->definition->name);
    }
}
