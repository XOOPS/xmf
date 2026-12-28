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
use Xmf\Presentation\Widget\Stock\RatingWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(RatingWidget::class)]
final class RatingWidgetTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): RatingWidget
    {
        $schema     = PropSchema::fromClass(RatingWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:rating',
            title: 'Rating',
            category: 'interaction',
            cacheTtl: null,
            template: null,
            description: 'Universal rating widget with multiple display styles',
            class: RatingWidget::class,
            manifestPath: null,
            dataProviderClass: null,
            schema: $schema,
        );

        return new RatingWidget($definition, $props);
    }

    // -----------------------------------------------------------------------
    // Attribute
    // -----------------------------------------------------------------------

    #[Test]
    public function hasWidgetAttributeWithCorrectName(): void
    {
        $ref   = new \ReflectionClass(RatingWidget::class);
        $attrs = $ref->getAttributes(Widget::class);

        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame('xmf:rating', $attr->name);
        self::assertTrue($attr->api);
    }

    // -----------------------------------------------------------------------
    // getData()
    // -----------------------------------------------------------------------

    #[Test]
    public function testGetDataReturnsProps(): void
    {
        $widget = $this->makeWidget([
            'module'         => 'xmfblog',
            'entityType'     => 'post',
            'entityId'       => 42,
            'allowAnonymous' => true,
        ]);
        $data = $widget->getData();

        self::assertArrayHasKey('module', $data);
        self::assertArrayHasKey('entityType', $data);
        self::assertArrayHasKey('entityId', $data);
        self::assertArrayHasKey('allowAnonymous', $data);

        self::assertSame('xmfblog', $data['module']);
        self::assertSame('post', $data['entityType']);
        self::assertSame(42, $data['entityId']);
        self::assertTrue($data['allowAnonymous']);
    }

    #[Test]
    public function testDefaultProps(): void
    {
        $widget = $this->makeWidget();
        $data   = $widget->getData();

        self::assertSame('', $data['module']);
        self::assertSame('', $data['entityType']);
        self::assertSame(0, $data['entityId']);
        self::assertFalse($data['allowAnonymous']);
    }

    // -----------------------------------------------------------------------
    // renderHtml()
    // -----------------------------------------------------------------------

    #[Test]
    public function testRenderHtmlContainsDataAttributes(): void
    {
        $widget = $this->makeWidget([
            'module'         => 'xmfblog',
            'entityType'     => 'post',
            'entityId'       => 7,
            'allowAnonymous' => true,
        ]);
        $html = $widget->renderHtml($widget->getData());

        self::assertMatchesRegularExpression('/class="[^"]*\bxmf-rating\b/', $html);
        self::assertStringContainsString('data-module="xmfblog"', $html);
        self::assertStringContainsString('data-entity-type="post"', $html);
        self::assertStringContainsString('data-entity-id="7"', $html);
        self::assertStringContainsString('data-allow-anonymous="1"', $html);
        self::assertStringContainsString('xmf-rating__thumb', $html);
    }

    #[Test]
    public function renderHtmlEscapesModuleAndEntityType(): void
    {
        $widget = $this->makeWidget([
            'module'     => '<script>bad</script>',
            'entityType' => '"injected"',
        ]);
        $html = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('&lt;script&gt;bad&lt;/script&gt;', $html);
        self::assertStringContainsString('&quot;injected&quot;', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    #[Test]
    public function renderHtmlAnonymousDisabledByDefault(): void
    {
        $widget = $this->makeWidget();
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('data-allow-anonymous="0"', $html);
    }
}
