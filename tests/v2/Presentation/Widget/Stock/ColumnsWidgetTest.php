<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Stock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\ColumnsWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(ColumnsWidget::class)]
final class ColumnsWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): ColumnsWidget
    {
        $schema     = PropSchema::fromClass(ColumnsWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:columns', title: 'Columns', category: 'layout',
            cacheTtl: null, template: null, description: '',
            class: ColumnsWidget::class, manifestPath: null,
            dataProviderClass: null, schema: $schema,
        );
        return new ColumnsWidget($definition, $props);
    }

    #[Test]
    public function hasWidgetAttribute(): void
    {
        $attr = (new \ReflectionClass(ColumnsWidget::class))
            ->getAttributes(Widget::class)[0]->newInstance();
        self::assertSame('xmf:columns', $attr->name);
    }

    #[Test]
    public function hasSixVariants(): void
    {
        self::assertCount(6, (new \ReflectionClass(ColumnsWidget::class))->getAttributes(WidgetVariant::class));
    }

    #[Test]
    public function getDataDefaults(): void
    {
        $data = $this->makeWidget()->getData();
        self::assertSame('2col', $data['layout']);
        self::assertSame([], $data['columns']);
    }

    #[Test]
    public function renderHtmlColumns(): void
    {
        $widget = $this->makeWidget(['columns' => [['content' => 'Left'], ['content' => 'Right']]]);
        $html = $widget->renderHtml($widget->getData());
        self::assertMatchesRegularExpression('/class="[^"]*\bxmf-columns\b/', $html);
        self::assertStringContainsString('xmf-columns__col', $html);
        self::assertStringContainsString('Left', $html);
        self::assertStringContainsString('Right', $html);
    }

    #[Test]
    public function isNotFinal(): void
    {
        self::assertFalse((new \ReflectionClass(ColumnsWidget::class))->isFinal());
    }
}
