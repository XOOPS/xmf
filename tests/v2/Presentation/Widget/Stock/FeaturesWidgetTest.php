<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Stock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\FeaturesWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(FeaturesWidget::class)]
final class FeaturesWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): FeaturesWidget
    {
        $schema = PropSchema::fromClass(FeaturesWidget::class);
        $def = new WidgetDefinition(name: 'xmf:features', title: 'Features', category: 'content', cacheTtl: null, template: null, description: '', class: FeaturesWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new FeaturesWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(FeaturesWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:features', $a->name); }
    #[Test] public function hasSevenVariants(): void { self::assertCount(7, (new \ReflectionClass(FeaturesWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame('', $d['title']); self::assertSame([], $d['items']); }
    #[Test] public function getDataWithItems(): void { $d = $this->makeWidget(['title' => 'Why Us', 'items' => [['icon' => 'bi bi-check', 'title' => 'Fast', 'text' => 'Quick']]])->getData(); self::assertSame('Why Us', $d['title']); self::assertCount(1, $d['items']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['title' => 'F', 'items' => [['title' => 'A', 'text' => 'B']]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-features', $h); self::assertStringContainsString('xmf-features__item', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(FeaturesWidget::class))->isFinal()); }
}
