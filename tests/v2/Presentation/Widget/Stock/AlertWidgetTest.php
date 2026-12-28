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
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\AlertWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(AlertWidget::class)]
final class AlertWidgetTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): AlertWidget
    {
        $schema     = PropSchema::fromClass(AlertWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:alert',
            title: 'Alert',
            category: 'ui',
            cacheTtl: null,
            template: null,
            description: 'Bootstrap-style alert notification',
            class: AlertWidget::class,
            manifestPath: null,
            dataProviderClass: null,
            schema: $schema,
        );

        return new AlertWidget($definition, $props);
    }

    // -----------------------------------------------------------------------
    // Attribute
    // -----------------------------------------------------------------------

    #[Test]
    public function hasWidgetAttributeWithCorrectName(): void
    {
        $ref   = new \ReflectionClass(AlertWidget::class);
        $attrs = $ref->getAttributes(Widget::class);

        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame('xmf:alert', $attr->name);
    }

    // -----------------------------------------------------------------------
    // getData()
    // -----------------------------------------------------------------------

    #[Test]
    public function getDataReturnsTypeTextAndDismissible(): void
    {
        $widget = $this->makeWidget(['type' => 'warning', 'text' => 'Something went wrong', 'dismissible' => false]);
        $data   = $widget->getData();

        self::assertArrayHasKey('type', $data);
        self::assertArrayHasKey('text', $data);
        self::assertArrayHasKey('dismissible', $data);

        self::assertSame('warning', $data['type']);
        self::assertSame('Something went wrong', $data['text']);
        self::assertFalse($data['dismissible']);
    }

    #[Test]
    public function getDataReturnsDefaultsWhenNoPropsProvided(): void
    {
        $widget = $this->makeWidget();
        $data   = $widget->getData();

        self::assertSame('info', $data['type']);
        self::assertSame('', $data['text']);
        self::assertTrue($data['dismissible']);
    }

    // -----------------------------------------------------------------------
    // renderHtml()
    // -----------------------------------------------------------------------

    #[Test]
    public function renderHtmlProducesAlertDivWithCorrectTypeClass(): void
    {
        $widget = $this->makeWidget(['type' => 'danger', 'text' => 'Error occurred']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertMatchesRegularExpression('/class="[^"]*\bxmf-alert\b/', $html);
        self::assertStringContainsString('xmf-alert--danger', $html);
        self::assertStringContainsString('role="alert"', $html);
        self::assertStringContainsString('Error occurred', $html);
    }

    #[Test]
    public function dismissibleAlertIncludesCloseButton(): void
    {
        $widget = $this->makeWidget(['type' => 'info', 'dismissible' => true]);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('xmf-alert__close', $html);
        self::assertStringContainsString('aria-label="Close"', $html);
    }

    #[Test]
    public function nonDismissibleAlertOmitsCloseButton(): void
    {
        $widget = $this->makeWidget(['type' => 'success', 'dismissible' => false]);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringNotContainsString('xmf-alert__close', $html);
    }

    #[Test]
    public function renderHtmlEscapesTextContent(): void
    {
        $widget = $this->makeWidget(['text' => '<script>alert("xss")</script>']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
    }
}
