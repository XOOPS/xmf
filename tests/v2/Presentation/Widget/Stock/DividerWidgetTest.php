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
use Xmf\Presentation\Widget\Stock\DividerWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(DividerWidget::class)]
final class DividerWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): DividerWidget
    {
        $schema = PropSchema::fromClass(DividerWidget::class);
        $def = new WidgetDefinition(name: 'xmf:divider', title: 'Divider', category: 'layout', cacheTtl: null, template: null, description: '', class: DividerWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new DividerWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(DividerWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:divider', $a->name); self::assertSame('layout', $a->category); }
    #[Test] public function hasThreeVariants(): void { self::assertCount(3, (new \ReflectionClass(DividerWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame('', $d['text']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['text' => 'Section Break']); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-divider', $h); self::assertStringContainsString('xmf-divider__text', $h); self::assertStringContainsString('Section Break', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(DividerWidget::class))->isFinal()); }
}
