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
use Xmf\Presentation\Widget\Stock\ShopWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(ShopWidget::class)]
final class ShopWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): ShopWidget
    {
        $schema = PropSchema::fromClass(ShopWidget::class);
        $def = new WidgetDefinition(name: 'xmf:shop', title: 'Product Cards', category: 'ecommerce', cacheTtl: null, template: null, description: '', class: ShopWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new ShopWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(ShopWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:shop', $a->name); self::assertSame('ecommerce', $a->category); }
    #[Test] public function hasFourVariants(): void { self::assertCount(4, (new \ReflectionClass(ShopWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame('', $d['title']); self::assertSame([], $d['products']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['title' => 'Shop', 'products' => [['name' => 'Widget Pro', 'price' => '$29']]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-shop', $h); self::assertStringContainsString('xmf-shop__product', $h); self::assertStringContainsString('Widget Pro', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(ShopWidget::class))->isFinal()); }
}
