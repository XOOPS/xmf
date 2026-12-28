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
use Xmf\Presentation\Widget\Stock\PartnersWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(PartnersWidget::class)]
final class PartnersWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): PartnersWidget
    {
        $schema = PropSchema::fromClass(PartnersWidget::class);
        $def = new WidgetDefinition(name: 'xmf:partners', title: 'Partners / Logo Cloud', category: 'social', cacheTtl: null, template: null, description: '', class: PartnersWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new PartnersWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(PartnersWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:partners', $a->name); self::assertSame('social', $a->category); }
    #[Test] public function hasFourVariants(): void { self::assertCount(4, (new \ReflectionClass(PartnersWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame('', $d['title']); self::assertSame([], $d['logos']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['title' => 'Our Partners', 'logos' => [['image' => '/logo.png', 'alt' => 'Acme']]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-partners', $h); self::assertStringContainsString('xmf-partners__image', $h); self::assertStringContainsString('/logo.png', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(PartnersWidget::class))->isFinal()); }
}
