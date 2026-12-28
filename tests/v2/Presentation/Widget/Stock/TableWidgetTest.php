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
use Xmf\Presentation\Widget\Stock\TableWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(TableWidget::class)]
final class TableWidgetTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /**
     * @param array<string, mixed> $props
     */
    private function makeWidget(array $props = []): TableWidget
    {
        $schema     = PropSchema::fromClass(TableWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:table',
            title: 'Data Table',
            category: 'admin',
            cacheTtl: null,
            template: null,
            description: 'Renders a simple HTML table from column/row data',
            class: TableWidget::class,
            manifestPath: null,
            dataProviderClass: null,
            schema: $schema,
        );

        return new TableWidget($definition, $props);
    }

    // -----------------------------------------------------------------------
    // Attribute
    // -----------------------------------------------------------------------

    #[Test]
    public function hasWidgetAttributeWithCorrectName(): void
    {
        $ref   = new \ReflectionClass(TableWidget::class);
        $attrs = $ref->getAttributes(Widget::class);

        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame('xmf:table', $attr->name);
    }

    // -----------------------------------------------------------------------
    // getData()
    // -----------------------------------------------------------------------

    #[Test]
    public function getDataReturnsColumnsRowsStripedAndHover(): void
    {
        $widget = $this->makeWidget(['striped' => false, 'hover' => false]);
        $data   = $widget->getData();

        self::assertArrayHasKey('columns', $data);
        self::assertArrayHasKey('rows', $data);
        self::assertArrayHasKey('striped', $data);
        self::assertArrayHasKey('hover', $data);

        self::assertFalse($data['striped']);
        self::assertFalse($data['hover']);
    }

    #[Test]
    public function getDataDefaultsToEmptyColumnsAndRows(): void
    {
        $widget = $this->makeWidget();
        $data   = $widget->getData();

        self::assertSame([], $data['columns']);
        self::assertSame([], $data['rows']);
        self::assertTrue($data['striped']);
        self::assertTrue($data['hover']);
    }

    // -----------------------------------------------------------------------
    // renderHtml()
    // -----------------------------------------------------------------------

    #[Test]
    public function renderHtmlProducesTableWithHeaders(): void
    {
        $widget = $this->makeWidget();
        $data   = [
            'columns' => ['Name', 'Email', 'Role'],
            'rows'    => [['Alice', 'alice@example.com', 'admin']],
            'striped' => true,
            'hover'   => true,
        ];
        $html = $widget->renderHtml($data);

        self::assertStringContainsString('<thead>', $html);
        self::assertStringContainsString('<th>Name</th>', $html);
        self::assertStringContainsString('<th>Email</th>', $html);
        self::assertStringContainsString('<th>Role</th>', $html);
        self::assertStringContainsString('<td>Alice</td>', $html);
        self::assertStringContainsString('<td>alice@example.com</td>', $html);
    }

    #[Test]
    public function stripedAndHoverClassesAppliedWhenTrue(): void
    {
        $widget = $this->makeWidget();
        $data   = ['columns' => [], 'rows' => [], 'striped' => true, 'hover' => true];
        $html   = $widget->renderHtml($data);

        self::assertStringContainsString('xmf-table--striped', $html);
        self::assertStringContainsString('xmf-table--hover', $html);
    }

    #[Test]
    public function stripedAndHoverClassesOmittedWhenFalse(): void
    {
        $widget = $this->makeWidget();
        $data   = ['columns' => [], 'rows' => [], 'striped' => false, 'hover' => false];
        $html   = $widget->renderHtml($data);

        self::assertStringNotContainsString('xmf-table--striped', $html);
        self::assertStringNotContainsString('xmf-table--hover', $html);
        self::assertMatchesRegularExpression('/class="xmf-table"/', $html);
    }

    #[Test]
    public function renderHtmlEscapesCellContent(): void
    {
        $widget = $this->makeWidget();
        $data   = [
            'columns' => ['Col <1>'],
            'rows'    => [['<script>evil()</script>', 'safe & sound']],
            'striped' => false,
            'hover'   => false,
        ];
        $html = $widget->renderHtml($data);

        self::assertStringContainsString('Col &lt;1&gt;', $html);
        self::assertStringContainsString('&lt;script&gt;evil()&lt;/script&gt;', $html);
        self::assertStringContainsString('safe &amp; sound', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    #[Test]
    public function renderHtmlOmitsTheadWhenNoColumns(): void
    {
        $widget = $this->makeWidget();
        $data   = ['columns' => [], 'rows' => [], 'striped' => false, 'hover' => false];
        $html   = $widget->renderHtml($data);

        self::assertStringNotContainsString('<thead>', $html);
        self::assertStringContainsString('<tbody>', $html);
    }
}
