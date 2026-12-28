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

namespace Xmf\Test\Portal\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\TestimonialWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(TestimonialWidget::class)]
final class TestimonialWidgetTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): TestimonialWidget
    {
        $schema     = PropSchema::fromClass(TestimonialWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:testimonial',
            title: 'Testimonial',
            category: 'social-proof',
            cacheTtl: null,
            template: null,
            description: '',
            class: TestimonialWidget::class,
            manifestPath: null,
            dataProviderClass: null,
            schema: $schema,
        );

        return new TestimonialWidget($definition, $props);
    }

    // -----------------------------------------------------------------------
    // Attribute
    // -----------------------------------------------------------------------

    #[Test]
    public function hasWidgetAttributeWithCorrectName(): void
    {
        $ref   = new \ReflectionClass(TestimonialWidget::class);
        $attrs = $ref->getAttributes(Widget::class);

        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame('xmf:testimonial', $attr->name);
        self::assertSame('social', $attr->category);
    }

    #[Test]
    public function hasThreeVariants(): void
    {
        $ref      = new \ReflectionClass(TestimonialWidget::class);
        $variants = $ref->getAttributes(WidgetVariant::class);

        self::assertCount(4, $variants);

        $names = array_map(
            static fn(\ReflectionAttribute $a) => $a->newInstance()->name,
            $variants,
        );
        self::assertSame(['quote', 'card', 'carousel', 'slider'], $names);
    }

    // -----------------------------------------------------------------------
    // getData()
    // -----------------------------------------------------------------------

    #[Test]
    public function getDataReturnsAllKeys(): void
    {
        $widget = $this->makeWidget([
            'author' => 'Jane Doe',
            'role'   => 'CEO',
            'text'   => 'Great product!',
            'image' => '/img/jane.jpg',
        ]);
        $data = $widget->getData();

        self::assertSame('Jane Doe', $data['author']);
        self::assertSame('CEO', $data['role']);
        self::assertSame('Great product!', $data['text']);
        self::assertSame('/img/jane.jpg', $data['image']);
        self::assertTrue($data['hasImage']);
        self::assertFalse($data['isPlaceholder']);
    }

    #[Test]
    public function getDataReturnsDefaults(): void
    {
        $widget = $this->makeWidget();
        $data   = $widget->getData();

        self::assertSame('', $data['author']);
        self::assertSame('', $data['role']);
        self::assertSame('', $data['text']);
        self::assertSame('', $data['image']);
        self::assertFalse($data['hasImage']);
        self::assertFalse($data['isPlaceholder']);
    }

    // -----------------------------------------------------------------------
    // renderHtml()
    // -----------------------------------------------------------------------

    #[Test]
    public function renderHtmlContainsTestimonialStructure(): void
    {
        $widget = $this->makeWidget([
            'author' => 'John Smith',
            'text'   => 'Excellent service!',
        ]);
        $html = $widget->renderHtml($widget->getData());

        self::assertMatchesRegularExpression('/class="[^"]*\bxmf-testimonial\b/', $html);
        self::assertStringContainsString('xmf-testimonial__text', $html);
        self::assertStringContainsString('xmf-testimonial__name', $html);
        self::assertStringContainsString('Excellent service!', $html);
        self::assertStringContainsString('John Smith', $html);
    }

    #[Test]
    public function renderHtmlShowsAvatarWhenProvided(): void
    {
        $widget = $this->makeWidget([
            'author' => 'Jane',
            'image' => '/img/avatar.png',
        ]);
        $html = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('<img', $html);
        self::assertStringContainsString('/img/avatar.png', $html);
        self::assertStringContainsString('xmf-testimonial__image', $html);
    }

    #[Test]
    public function renderHtmlOmitsAvatarWhenEmpty(): void
    {
        $widget = $this->makeWidget(['author' => 'Bob']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringNotContainsString('<img', $html);
    }

    #[Test]
    public function renderHtmlShowsRoleWhenProvided(): void
    {
        $widget = $this->makeWidget(['author' => 'Alice', 'role' => 'CTO']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('xmf-testimonial__role', $html);
        self::assertStringContainsString('CTO', $html);
    }

    #[Test]
    public function renderHtmlOmitsRoleWhenEmpty(): void
    {
        $widget = $this->makeWidget(['author' => 'Bob']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringNotContainsString('xmf-testimonial__role', $html);
    }

    #[Test]
    public function renderHtmlEscapesContent(): void
    {
        $widget = $this->makeWidget(['text' => '<b>Bold & "quoted"</b>']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('&lt;b&gt;Bold &amp; &quot;quoted&quot;&lt;/b&gt;', $html);
        self::assertStringNotContainsString('<b>Bold', $html);
    }
}
