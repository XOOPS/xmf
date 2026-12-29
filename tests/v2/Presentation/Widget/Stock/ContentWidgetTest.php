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
use Xmf\Presentation\Widget\Stock\ContentWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(ContentWidget::class)]
final class ContentWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): ContentWidget
    {
        $schema = PropSchema::fromClass(ContentWidget::class);
        $def = new WidgetDefinition(name: 'xmf:content', title: 'Content Section', category: 'content', cacheTtl: null, template: null, description: '', class: ContentWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new ContentWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(ContentWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:content', $a->name); self::assertSame('content', $a->category); }
    #[Test] public function hasFiveVariants(): void { self::assertCount(5, (new \ReflectionClass(ContentWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame('', $d['title']); self::assertSame('', $d['text']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['title' => 'About Us', 'text' => 'Hello']); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-content', $h); self::assertStringContainsString('xmf-content__title', $h); self::assertStringContainsString('xmf-content__text', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(ContentWidget::class))->isFinal()); }

    #[Test] public function showsTheSubtitleAndThePicture(): void
    {
        $w = $this->makeWidget(['title' => 'T', 'subtitle' => 'Since 1998', 'image' => 'a.svg?x="1"', 'imagePosition' => 'left', 'imageAlt' => 'A boat']);
        $h = $w->renderHtml($w->getData());
        self::assertStringContainsString('Since 1998', $h);
        self::assertStringContainsString('src="a.svg?x=&quot;1&quot;" alt="A boat"', $h);
        self::assertStringContainsString('xmf-content--image-left" style="display:flex;flex-wrap:wrap;flex-direction:row-reverse;', $h);
        $w = $this->makeWidget(['title' => 'T']);
        self::assertStringNotContainsString('<img', $w->renderHtml($w->getData()));
    }
}
