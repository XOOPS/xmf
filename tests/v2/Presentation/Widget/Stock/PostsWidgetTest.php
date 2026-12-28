<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Stock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\PostsWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(PostsWidget::class)]
final class PostsWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): PostsWidget
    {
        $schema     = PropSchema::fromClass(PostsWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:posts', title: 'Content Cards', category: 'content',
            cacheTtl: null, template: null, description: '',
            class: PostsWidget::class, manifestPath: null,
            dataProviderClass: null, schema: $schema,
        );
        return new PostsWidget($definition, $props);
    }

    #[Test]
    public function hasWidgetAttribute(): void
    {
        $attr = (new \ReflectionClass(PostsWidget::class))
            ->getAttributes(Widget::class)[0]->newInstance();
        self::assertSame('xmf:posts', $attr->name);
    }

    #[Test]
    public function hasFiveVariants(): void
    {
        self::assertCount(5, (new \ReflectionClass(PostsWidget::class))->getAttributes(WidgetVariant::class));
    }

    #[Test]
    public function getDataReturnsDefaults(): void
    {
        $data = $this->makeWidget()->getData();
        self::assertSame([], $data['items']);
        self::assertSame(3, $data['limit']);
        self::assertSame(3, $data['columns']);
    }

    #[Test]
    public function getDataPassesItems(): void
    {
        $items = [['title' => 'A', 'url' => '/a'], ['title' => 'B', 'url' => '/b']];
        $data = $this->makeWidget(['items' => $items])->getData();
        self::assertCount(2, $data['items']);
    }

    #[Test]
    public function renderHtmlEmptyState(): void
    {
        $widget = $this->makeWidget();
        $html = $widget->renderHtml($widget->getData());
        self::assertStringContainsString('xmf-posts--empty', $html);
    }

    #[Test]
    public function renderHtmlWithItems(): void
    {
        $widget = $this->makeWidget(['items' => [['title' => 'Post 1', 'url' => '/p1', 'excerpt' => 'Summary']]]);
        $html = $widget->renderHtml($widget->getData());
        self::assertStringContainsString('xmf-posts__item', $html);
        self::assertStringContainsString('Post 1', $html);
        self::assertStringContainsString('/p1', $html);
        self::assertStringContainsString('Summary', $html);
    }

    #[Test]
    public function isNotFinal(): void
    {
        self::assertFalse((new \ReflectionClass(PostsWidget::class))->isFinal());
    }
}
