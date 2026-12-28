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
use Xmf\Presentation\Widget\Stock\AccordionWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(AccordionWidget::class)]
final class AccordionWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): AccordionWidget
    {
        $schema = PropSchema::fromClass(AccordionWidget::class);
        $def = new WidgetDefinition(name: 'xmf:accordion', title: 'Accordion / FAQ', category: 'content', cacheTtl: null, template: null, description: '', class: AccordionWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new AccordionWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(AccordionWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:accordion', $a->name); self::assertSame('content', $a->category); }
    #[Test] public function hasTwoVariants(): void { self::assertCount(2, (new \ReflectionClass(AccordionWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame('', $d['title']); self::assertSame([], $d['items']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['title' => 'FAQ', 'items' => [['heading' => 'Q1', 'body' => 'A1']]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-accordion', $h); self::assertStringContainsString('xmf-accordion__item', $h); self::assertStringContainsString('xmf-accordion__body', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(AccordionWidget::class))->isFinal()); }

    #[Test] public function opensWithTheKeyboardAndWithoutAScript(): void
    {
        $items = [['heading' => 'Q1', 'body' => 'A1', 'open' => true], ['heading' => 'Q2', 'body' => 'A2']];
        $w = $this->makeWidget(['items' => $items]);
        $h = $w->renderHtml($w->getData());
        self::assertSame(2, preg_match_all('/<details [^>]*name="([^"]+)"/', $h, $names));
        self::assertCount(1, array_unique($names[1]));
        self::assertSame(1, preg_match_all('/<details [^>]* open /', $h));
        self::assertStringNotContainsString('<script', $h);
        $w = $this->makeWidget(['items' => $items, 'alwaysOpen' => true]);
        self::assertStringNotContainsString(' name=', $w->renderHtml($w->getData()));
    }
}
