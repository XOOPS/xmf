<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Stock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\PricingWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(PricingWidget::class)]
final class PricingWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): PricingWidget
    {
        $schema = PropSchema::fromClass(PricingWidget::class);
        $def = new WidgetDefinition(name: 'xmf:pricing', title: 'Pricing', category: 'marketing', cacheTtl: null, template: null, description: '', class: PricingWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new PricingWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(PricingWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:pricing', $a->name); }
    #[Test] public function hasFourVariants(): void { self::assertCount(4, (new \ReflectionClass(PricingWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame('', $d['title']); self::assertSame([], $d['plans']); }
    #[Test] public function getDataWithPlans(): void { $d = $this->makeWidget(['plans' => [['name' => 'Pro', 'price' => '$29']]])->getData(); self::assertCount(1, $d['plans']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['plans' => [['name' => 'Basic', 'price' => '$9']]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-pricing', $h); self::assertStringContainsString('xmf-pricing__plan', $h); self::assertStringContainsString('Basic', $h); }
    #[Test] public function highlightedPlan(): void { $w = $this->makeWidget(['plans' => [['name' => 'Pro', 'price' => '$29', 'highlighted' => true]]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-pricing__plan--highlighted', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(PricingWidget::class))->isFinal()); }
}
