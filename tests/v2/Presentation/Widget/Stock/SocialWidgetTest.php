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
use Xmf\Presentation\Widget\Stock\SocialWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(SocialWidget::class)]
final class SocialWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): SocialWidget
    {
        $schema = PropSchema::fromClass(SocialWidget::class);
        $def = new WidgetDefinition(name: 'xmf:social', title: 'Social Links', category: 'social', cacheTtl: null, template: null, description: '', class: SocialWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new SocialWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(SocialWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:social', $a->name); self::assertSame('social', $a->category); }
    #[Test] public function hasFiveVariants(): void { self::assertCount(5, (new \ReflectionClass(SocialWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame([], $d['items']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['items' => [['url' => 'https://twitter.com', 'label' => 'Twitter', 'icon' => 'bi bi-twitter']]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-social', $h); self::assertStringContainsString('xmf-social__link', $h); self::assertStringContainsString('Twitter', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(SocialWidget::class))->isFinal()); }
}
