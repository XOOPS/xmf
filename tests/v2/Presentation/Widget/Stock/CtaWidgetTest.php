<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Stock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\CtaWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(CtaWidget::class)]
final class CtaWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): CtaWidget
    {
        $schema     = PropSchema::fromClass(CtaWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:cta', title: 'CTA', category: 'marketing',
            cacheTtl: null, template: null, description: '',
            class: CtaWidget::class, manifestPath: null,
            dataProviderClass: null, schema: $schema,
        );
        return new CtaWidget($definition, $props);
    }

    #[Test]
    public function hasWidgetAttribute(): void
    {
        $ref = new \ReflectionClass(CtaWidget::class);
        $attr = $ref->getAttributes(Widget::class)[0]->newInstance();
        self::assertSame('xmf:cta', $attr->name);
        self::assertSame('marketing', $attr->category);
    }

    #[Test]
    public function hasSixVariants(): void
    {
        $ref = new \ReflectionClass(CtaWidget::class);
        self::assertCount(6, $ref->getAttributes(WidgetVariant::class));
    }

    #[Test]
    public function getDataReturnsProps(): void
    {
        $widget = $this->makeWidget(['heading' => 'Act Now', 'buttonText' => 'Go', 'buttonUrl' => '/go']);
        $data = $widget->getData();
        self::assertSame('Act Now', $data['heading']);
        self::assertSame('Go', $data['buttonText']);
        self::assertSame('/go', $data['buttonUrl']);
    }

    #[Test]
    public function getDataReturnsDefaults(): void
    {
        $data = $this->makeWidget()->getData();
        self::assertSame('', $data['heading']);
        self::assertSame('', $data['buttonText']);
        self::assertSame('', $data['buttonUrl']);
    }

    #[Test]
    public function renderHtmlUsesBem(): void
    {
        $html = $this->makeWidget(['heading' => 'Test', 'buttonText' => 'Click', 'buttonUrl' => '/x'])->renderHtml(
            $this->makeWidget(['heading' => 'Test', 'buttonText' => 'Click', 'buttonUrl' => '/x'])->getData()
        );
        self::assertMatchesRegularExpression('/class="[^"]*\bxmf-cta\b/', $html);
        self::assertStringContainsString('xmf-cta__heading', $html);
        self::assertStringContainsString('xmf-cta__button', $html);
    }

    #[Test]
    public function renderHtmlEscapes(): void
    {
        $widget = $this->makeWidget(['heading' => '<script>x</script>']);
        $html = $widget->renderHtml($widget->getData());
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>x', $html);
    }

    #[Test]
    public function isNotFinal(): void
    {
        self::assertFalse((new \ReflectionClass(CtaWidget::class))->isFinal());
    }
}
