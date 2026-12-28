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

namespace Xmf\Test\Presentation\Widget\Stock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\TabsWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(TabsWidget::class)]
final class TabsWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): TabsWidget
    {
        $schema = PropSchema::fromClass(TabsWidget::class);
        $def = new WidgetDefinition(name: 'xmf:tabs', title: 'Tabs', category: 'ui', cacheTtl: null, template: null, description: '', class: TabsWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new TabsWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(TabsWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:tabs', $a->name); self::assertSame('ui', $a->category); }
    #[Test] public function hasOneVariant(): void { self::assertCount(1, (new \ReflectionClass(TabsWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame([], $d['items']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['items' => [['title' => 'Tab 1', 'content' => 'Content 1', 'active' => true]]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-tabs', $h); self::assertStringContainsString('xmf-tabs__tab', $h); self::assertStringContainsString('xmf-tabs__panel', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(TabsWidget::class))->isFinal()); }
}
