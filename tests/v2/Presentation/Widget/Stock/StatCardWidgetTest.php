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
use Xmf\Presentation\Widget\Stock\StatCardWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(StatCardWidget::class)]
final class StatCardWidgetTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): StatCardWidget
    {
        $schema     = PropSchema::fromClass(StatCardWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:stat_card',
            title: 'Stat Card',
            category: 'admin',
            cacheTtl: null,
            template: null,
            description: 'Displays a statistic with title, value, optional icon and link',
            class: StatCardWidget::class,
            manifestPath: null,
            dataProviderClass: null,
            schema: $schema,
        );

        return new StatCardWidget($definition, $props);
    }

    // -----------------------------------------------------------------------
    // Attribute
    // -----------------------------------------------------------------------

    #[Test]
    public function hasWidgetAttributeWithCorrectName(): void
    {
        $ref   = new \ReflectionClass(StatCardWidget::class);
        $attrs = $ref->getAttributes(Widget::class);

        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame('xmf:stat_card', $attr->name);
    }

    // -----------------------------------------------------------------------
    // getData()
    // -----------------------------------------------------------------------

    #[Test]
    public function getDataReturnsExpectedKeys(): void
    {
        $widget = $this->makeWidget(['cardTitle' => 'Users', 'value' => '42', 'tone' => 'success']);
        $data   = $widget->getData();

        self::assertArrayHasKey('cardTitle', $data);
        self::assertArrayHasKey('value', $data);
        self::assertArrayHasKey('icon', $data);
        self::assertArrayHasKey('link', $data);
        self::assertArrayHasKey('tone', $data);

        self::assertSame('Users', $data['cardTitle']);
        self::assertSame('42', $data['value']);
        self::assertSame('success', $data['tone']);
    }

    #[Test]
    public function getDataReturnsDefaultsWhenNoPropsProvided(): void
    {
        $widget = $this->makeWidget();
        $data   = $widget->getData();

        self::assertSame('', $data['cardTitle']);
        self::assertSame('0', $data['value']);
        self::assertSame('', $data['icon']);
        self::assertSame('', $data['link']);
        self::assertSame('primary', $data['tone']);
    }

    // -----------------------------------------------------------------------
    // renderHtml()
    // -----------------------------------------------------------------------

    #[Test]
    public function renderHtmlProducesCorrectBemClasses(): void
    {
        $widget = $this->makeWidget(['tone' => 'success']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertMatchesRegularExpression('/class="[^"]*\bxmf-stat-card\b/', $html);
        self::assertStringContainsString('xmf-stat-card--success', $html);
        self::assertStringContainsString('xmf-stat-card__title', $html);
        self::assertStringContainsString('xmf-stat-card__value', $html);
    }

    #[Test]
    public function renderHtmlEscapesTitleAndValue(): void
    {
        $widget = $this->makeWidget([
            'cardTitle' => '<b>Users & Admins</b>',
            'value'     => '42 > 0',
        ]);
        $html = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('&lt;b&gt;Users &amp; Admins&lt;/b&gt;', $html);
        self::assertStringContainsString('42 &gt; 0', $html);
        self::assertStringNotContainsString('<b>Users', $html);
    }

    #[Test]
    public function renderHtmlIncludesLinkWhenProvided(): void
    {
        $widget = $this->makeWidget(['value' => '99', 'link' => '/admin/users']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('<a href="/admin/users">99</a>', $html);
    }

    #[Test]
    public function renderHtmlOmitsLinkTagWhenLinkIsEmpty(): void
    {
        $widget = $this->makeWidget(['value' => '5']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringNotContainsString('<a ', $html);
        self::assertStringContainsString('>5<', $html);
    }

    #[Test]
    public function renderHtmlIncludesIconWhenProvided(): void
    {
        $widget = $this->makeWidget(['icon' => 'fa fa-users']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('<i class="fa fa-users"></i>', $html);
    }

    #[Test]
    public function renderHtmlOmitsIconTagWhenIconIsEmpty(): void
    {
        $widget = $this->makeWidget();
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringNotContainsString('<i ', $html);
    }
}
