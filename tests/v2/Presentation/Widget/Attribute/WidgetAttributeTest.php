<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Attribute;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;

#[CoversClass(Widget::class)]
final class WidgetAttributeTest extends TestCase
{
    #[Test]
    public function constructionStoresAllProperties(): void
    {
        $attr = new Widget(
            name: 'recent-posts',
            title: 'Recent Posts',
            category: 'content',
            cacheTtl: 300,
            template: 'widgets/recent-posts.tpl',
            description: 'Displays the most recent posts.',
        );

        self::assertSame('recent-posts', $attr->name);
        self::assertSame('Recent Posts', $attr->title);
        self::assertSame('content', $attr->category);
        self::assertSame(300, $attr->cacheTtl);
        self::assertSame('widgets/recent-posts.tpl', $attr->template);
        self::assertSame('Displays the most recent posts.', $attr->description);
    }

    #[Test]
    public function defaultValuesForOptionalParams(): void
    {
        $attr = new Widget(name: 'simple-widget');

        self::assertSame('simple-widget', $attr->name);
        self::assertSame('', $attr->title);
        self::assertSame('', $attr->category);
        self::assertNull($attr->cacheTtl);
        self::assertNull($attr->template);
        self::assertSame('', $attr->description);
    }

    #[Test]
    public function isReadonlyClass(): void
    {
        $ref = new \ReflectionClass(Widget::class);
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function reflectionConfirmsTargetClass(): void
    {
        $ref = new \ReflectionClass(Widget::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame(\Attribute::TARGET_CLASS, $attr->flags);
    }
}
