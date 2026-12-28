<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Stock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\CounterWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(CounterWidget::class)]
final class CounterWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): CounterWidget
    {
        $schema = PropSchema::fromClass(CounterWidget::class);
        $def = new WidgetDefinition(name: 'xmf:counter', title: 'Counter', category: 'content', cacheTtl: null, template: null, description: '', class: CounterWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new CounterWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(CounterWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:counter', $a->name); }
    #[Test] public function hasFourVariants(): void { self::assertCount(4, (new \ReflectionClass(CounterWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame([], $d['items']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['items' => [['value' => '42', 'label' => 'Users']]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-counter__item', $h); self::assertStringContainsString('xmf-counter__value', $h); self::assertStringContainsString('42', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(CounterWidget::class))->isFinal()); }
}
