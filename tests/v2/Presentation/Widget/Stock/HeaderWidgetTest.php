<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Stock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\HeaderWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(HeaderWidget::class)]
final class HeaderWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): HeaderWidget
    {
        $schema     = PropSchema::fromClass(HeaderWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:header', title: 'Header', category: 'layout',
            cacheTtl: null, template: null, description: '',
            class: HeaderWidget::class, manifestPath: null,
            dataProviderClass: null, schema: $schema,
        );
        return new HeaderWidget($definition, $props);
    }

    #[Test]
    public function hasWidgetAttribute(): void
    {
        $attr = (new \ReflectionClass(HeaderWidget::class))
            ->getAttributes(Widget::class)[0]->newInstance();
        self::assertSame('xmf:header', $attr->name);
    }

    #[Test]
    public function hasFourVariants(): void
    {
        self::assertCount(4, (new \ReflectionClass(HeaderWidget::class))->getAttributes(WidgetVariant::class));
    }

    #[Test]
    public function getDataReturnsDefaults(): void
    {
        $data = $this->makeWidget()->getData();
        self::assertSame('', $data['brand']);
        self::assertSame([], $data['links']);
    }

    #[Test]
    public function renderHtmlBrand(): void
    {
        $widget = $this->makeWidget(['brand' => 'MySite']);
        $html = $widget->renderHtml($widget->getData());
        self::assertStringContainsString('xmf-header__brand', $html);
        self::assertStringContainsString('MySite', $html);
    }

    #[Test]
    public function renderHtmlLinks(): void
    {
        $widget = $this->makeWidget(['links' => [['label' => 'Home', 'url' => '/']]]);
        $html = $widget->renderHtml($widget->getData());
        self::assertStringContainsString('xmf-header__nav', $html);
        self::assertStringContainsString('Home', $html);
    }

    #[Test]
    public function isNotFinal(): void
    {
        self::assertFalse((new \ReflectionClass(HeaderWidget::class))->isFinal());
    }
}
