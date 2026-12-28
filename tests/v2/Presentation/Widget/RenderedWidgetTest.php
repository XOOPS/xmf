<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\RenderedWidget;

#[CoversClass(RenderedWidget::class)]
final class RenderedWidgetTest extends TestCase
{
    #[Test]
    public function constructionStoresHtmlCssJsMeta(): void
    {
        $widget = new RenderedWidget(
            html: '<div>Hello</div>',
            css: ['widget.css'],
            js: ['widget.js'],
            meta: ['cache' => true],
        );

        self::assertSame('<div>Hello</div>', $widget->html);
        self::assertSame(['widget.css'], $widget->css);
        self::assertSame(['widget.js'], $widget->js);
        self::assertSame(['cache' => true], $widget->meta);
    }

    #[Test]
    public function toStringReturnsHtml(): void
    {
        $widget = new RenderedWidget(html: '<span>Test</span>');

        self::assertSame('<span>Test</span>', (string) $widget);
    }

    #[Test]
    public function defaultsForCssJsMetaAreEmptyArrays(): void
    {
        $widget = new RenderedWidget(html: '');

        self::assertSame([], $widget->css);
        self::assertSame([], $widget->js);
        self::assertSame([], $widget->meta);
    }

    #[Test]
    public function populatedCssAndJsArrays(): void
    {
        $widget = new RenderedWidget(
            html: '<div></div>',
            css: ['base.css', 'theme.css'],
            js: ['app.js', 'widget.js'],
        );

        self::assertCount(2, $widget->css);
        self::assertSame('base.css', $widget->css[0]);
        self::assertSame('theme.css', $widget->css[1]);
        self::assertCount(2, $widget->js);
        self::assertSame('app.js', $widget->js[0]);
        self::assertSame('widget.js', $widget->js[1]);
    }
}
