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
use Xmf\Presentation\Widget\Event\WidgetRendered;
use Xmf\Presentation\Widget\ManifestWidget;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\RenderedWidget;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetInterface;

#[CoversClass(WidgetRendered::class)]
final class WidgetRenderedTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeWidget(): WidgetInterface
    {
        $definition = new WidgetDefinition(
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

        return new ManifestWidget($definition, []);
    }

    // -----------------------------------------------------------------------
    // Constructor / property storage
    // -----------------------------------------------------------------------

    #[Test]
    public function constructorStoresWidget(): void
    {
        $widget = $this->makeWidget();
        $result = new RenderedWidget('<div>hello</div>');
        $event  = new WidgetRendered($widget, $result, 12.5);

        self::assertSame($widget, $event->source);
    }

    #[Test]
    public function constructorStoresRenderedWidget(): void
    {
        $widget = $this->makeWidget();
        $result = new RenderedWidget('<div>hello</div>');
        $event  = new WidgetRendered($widget, $result, 12.5);

        self::assertSame($result, $event->result);
    }

    #[Test]
    public function constructorStoresRenderTimeMs(): void
    {
        $widget = $this->makeWidget();
        $result = new RenderedWidget('<span/>');
        $event  = new WidgetRendered($widget, $result, 7.25);

        self::assertSame(7.25, $event->renderTimeMs);
    }

    // -----------------------------------------------------------------------
    // Type checks
    // -----------------------------------------------------------------------

    #[Test]
    public function renderTimeMsIsAFloat(): void
    {
        $widget = $this->makeWidget();
        $result = new RenderedWidget('<p>content</p>');
        $event  = new WidgetRendered($widget, $result, 0.001);

        self::assertIsFloat($event->renderTimeMs);
    }

    #[Test]
    public function renderTimeMsCanBeZero(): void
    {
        $widget = $this->makeWidget();
        $result = new RenderedWidget('');
        $event  = new WidgetRendered($widget, $result, 0.0);

        self::assertSame(0.0, $event->renderTimeMs);
    }

    // -----------------------------------------------------------------------
    // EventInterface contract
    // -----------------------------------------------------------------------

    #[Test]
    public function implementsEventInterface(): void
    {
        $widget = $this->makeWidget();
        $result = new RenderedWidget('<div/>');
        $event  = new WidgetRendered($widget, $result, 1.0);

        self::assertInstanceOf(EventInterface::class, $event);
    }
}
