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
use Xmf\Presentation\Widget\Stock\FooterWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(FooterWidget::class)]
final class FooterWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): FooterWidget
    {
        $schema = PropSchema::fromClass(FooterWidget::class);
        $def = new WidgetDefinition(name: 'xmf:footer', title: 'Footer', category: 'layout', cacheTtl: null, template: null, description: '', class: FooterWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new FooterWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(FooterWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:footer', $a->name); self::assertSame('layout', $a->category); }
    #[Test] public function hasFiveVariants(): void { self::assertCount(5, (new \ReflectionClass(FooterWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame('', $d['copyright']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['copyright' => '2026 Acme Corp']); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-footer', $h); self::assertStringContainsString('xmf-footer__copyright', $h); self::assertStringContainsString('2026 Acme Corp', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(FooterWidget::class))->isFinal()); }
}
