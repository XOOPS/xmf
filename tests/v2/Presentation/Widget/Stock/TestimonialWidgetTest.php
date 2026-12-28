<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Stock;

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
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): TestimonialWidget
    {
        $schema     = PropSchema::fromClass(TestimonialWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:testimonial', title: 'Testimonial', category: 'social',
            cacheTtl: null, template: null, description: '',
            class: TestimonialWidget::class, manifestPath: null,
            dataProviderClass: null, schema: $schema,
        );
        return new TestimonialWidget($definition, $props);
    }

    #[Test]
    public function hasWidgetAttribute(): void
    {
        $attr = (new \ReflectionClass(TestimonialWidget::class))
            ->getAttributes(Widget::class)[0]->newInstance();
        self::assertSame('xmf:testimonial', $attr->name);
        self::assertSame('social', $attr->category);
    }

    #[Test]
    public function hasFourVariants(): void
    {
        $ref = new \ReflectionClass(TestimonialWidget::class);
        $variants = $ref->getAttributes(WidgetVariant::class);
        self::assertCount(4, $variants);
        $names = array_map(fn(\ReflectionAttribute $a) => $a->newInstance()->name, $variants);
        self::assertSame(['quote', 'card', 'carousel', 'slider'], $names);
    }

    #[Test]
    public function getDataReturnsProps(): void
    {
        $data = $this->makeWidget([
            'author' => 'Jane', 'role' => 'CEO', 'text' => 'Great!', 'image' => '/img/j.jpg',
        ])->getData();
        self::assertSame('Jane', $data['author']);
        self::assertSame('CEO', $data['role']);
        self::assertSame('Great!', $data['text']);
        self::assertSame('/img/j.jpg', $data['image']);
        self::assertTrue($data['hasImage']);
        self::assertFalse($data['isPlaceholder']);
    }

    #[Test]
    public function getDataDefaults(): void
    {
        $data = $this->makeWidget()->getData();
        self::assertSame('', $data['author']);
        self::assertSame('', $data['image']);
        self::assertFalse($data['hasImage']);
        self::assertFalse($data['isPlaceholder']);
    }

    #[Test]
    public function placeholderDetected(): void
    {
        $data = $this->makeWidget(['image' => 'placeholder'])->getData();
        self::assertTrue($data['hasImage']);
        self::assertTrue($data['isPlaceholder']);
    }

    #[Test]
    public function renderHtmlBem(): void
    {
        $widget = $this->makeWidget(['author' => 'Bob', 'text' => 'Nice!']);
        $html = $widget->renderHtml($widget->getData());
        self::assertMatchesRegularExpression('/class="[^"]*\bxmf-testimonial\b/', $html);
        self::assertStringContainsString('xmf-testimonial__text', $html);
        self::assertStringContainsString('xmf-testimonial__name', $html);
        self::assertStringContainsString('Bob', $html);
    }

    #[Test]
    public function renderHtmlPlaceholderSvg(): void
    {
        $widget = $this->makeWidget(['author' => 'X', 'image' => 'placeholder']);
        $html = $widget->renderHtml($widget->getData());
        self::assertStringContainsString('xmf-testimonial__image--placeholder', $html);
        self::assertStringContainsString('<svg', $html);
    }

    #[Test]
    public function renderHtmlRealImage(): void
    {
        $widget = $this->makeWidget(['author' => 'Y', 'image' => '/photo.jpg']);
        $html = $widget->renderHtml($widget->getData());
        self::assertStringContainsString('<img', $html);
        self::assertStringContainsString('/photo.jpg', $html);
        self::assertStringContainsString('xmf-testimonial__image', $html);
    }

    #[Test]
    public function renderHtmlNoImageOmitted(): void
    {
        $widget = $this->makeWidget(['author' => 'Z']);
        $html = $widget->renderHtml($widget->getData());
        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString('xmf-testimonial__image', $html);
    }

    #[Test]
    public function renderHtmlEscapes(): void
    {
        $widget = $this->makeWidget(['text' => '<b>XSS</b>']);
        $html = $widget->renderHtml($widget->getData());
        self::assertStringContainsString('&lt;b&gt;', $html);
        self::assertStringNotContainsString('<b>XSS', $html);
    }

    #[Test]
    public function isNotFinal(): void
    {
        self::assertFalse((new \ReflectionClass(TestimonialWidget::class))->isFinal());
    }
}
