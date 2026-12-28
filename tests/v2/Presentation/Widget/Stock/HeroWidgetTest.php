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
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\HeroWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(HeroWidget::class)]
final class HeroWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): HeroWidget
    {
        $schema     = PropSchema::fromClass(HeroWidget::class);
        $definition = new WidgetDefinition(
            name: 'xmf:hero',
            title: 'Hero Banner',
            category: 'layout',
            cacheTtl: null,
            template: null,
            description: 'Full-width hero section',
            class: HeroWidget::class,
            manifestPath: null,
            dataProviderClass: null,
            schema: $schema,
        );

        return new HeroWidget($definition, $props);
    }

    #[Test]
    public function hasWidgetAttribute(): void
    {
        $ref   = new \ReflectionClass(HeroWidget::class);
        $attrs = $ref->getAttributes(Widget::class);

        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame('xmf:hero', $attr->name);
        self::assertSame('layout', $attr->category);
    }

    #[Test]
    public function hasSixVariants(): void
    {
        $ref      = new \ReflectionClass(HeroWidget::class);
        $variants = $ref->getAttributes(WidgetVariant::class);

        self::assertCount(6, $variants);

        $names = array_map(
            static fn(\ReflectionAttribute $a) => $a->newInstance()->name,
            $variants,
        );
        self::assertContains('centered', $names);
        self::assertContains('fullscreen', $names);
        self::assertContains('video', $names);
        self::assertContains('full-width', $names);
    }

    #[Test]
    public function getDataReturnsAllProps(): void
    {
        $widget = $this->makeWidget([
            'heading'    => 'Hello World',
            'subheading' => 'A subtitle',
            'ctaText'    => 'Click Me',
            'ctaUrl'     => '/page',
            'bgImage'    => '/img/hero.jpg',
        ]);
        $data = $widget->getData();

        self::assertSame('Hello World', $data['heading']);
        self::assertSame('A subtitle', $data['subheading']);
        self::assertSame('Click Me', $data['ctaText']);
        self::assertSame('/page', $data['ctaUrl']);
        self::assertSame('/img/hero.jpg', $data['bgImage']);
    }

    #[Test]
    public function getDataReturnsDefaults(): void
    {
        $widget = $this->makeWidget();
        $data   = $widget->getData();

        self::assertSame('', $data['heading']);
        self::assertSame('', $data['subheading']);
        self::assertSame('', $data['ctaText']);
        self::assertSame('', $data['ctaUrl']);
        self::assertSame('', $data['bgImage']);
    }

    #[Test]
    public function renderHtmlUsesBemClasses(): void
    {
        $widget = $this->makeWidget([
            'heading'    => 'Test Hero',
            'subheading' => 'Sub text',
            'ctaText'    => 'Go',
            'ctaUrl'     => '/go',
        ]);
        $html = $widget->renderHtml($widget->getData());

        self::assertMatchesRegularExpression('/class="[^"]*\bxmf-hero\b/', $html);
        self::assertStringContainsString('xmf-hero__heading', $html);
        self::assertStringContainsString('Test Hero', $html);
        self::assertStringContainsString('xmf-hero__subheading', $html);
        self::assertStringContainsString('Sub text', $html);
        self::assertStringContainsString('xmf-hero__cta', $html);
        self::assertStringContainsString('/go', $html);
    }

    #[Test]
    public function renderHtmlOmitsCtaWhenNoUrl(): void
    {
        $widget = $this->makeWidget(['heading' => 'No CTA']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringNotContainsString('xmf-hero__cta', $html);
    }

    #[Test]
    public function renderHtmlEscapesContent(): void
    {
        $widget = $this->makeWidget(['heading' => '<script>xss</script>']);
        $html   = $widget->renderHtml($widget->getData());

        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>xss', $html);
    }

    #[Test]
    public function isNotFinal(): void
    {
        $ref = new \ReflectionClass(HeroWidget::class);
        self::assertFalse($ref->isFinal());
    }
}
