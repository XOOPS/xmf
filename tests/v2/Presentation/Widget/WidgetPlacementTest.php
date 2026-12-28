<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\WidgetPlacement;

#[CoversClass(WidgetPlacement::class)]
final class WidgetPlacementTest extends TestCase
{
    #[Test]
    public function defaultValuesAreAppliedCorrectly(): void
    {
        $placement = new WidgetPlacement(
            areaName: 'sidebar',
            widgetName: 'recent-posts',
        );

        self::assertSame('sidebar', $placement->areaName);
        self::assertSame('recent-posts', $placement->widgetName);
        self::assertSame(50, $placement->weight);
        self::assertSame([], $placement->props);
        self::assertNull($placement->variant);
        self::assertNull($placement->pageFilter);
        self::assertNull($placement->moduleFilter);
    }

    #[Test]
    public function fullConstructorStoresAllFields(): void
    {
        $props = ['color' => 'blue', 'limit' => 10];

        $placement = new WidgetPlacement(
            areaName: 'footer',
            widgetName: 'newsletter',
            weight: 10,
            props: $props,
            variant: 'compact',
            pageFilter: 'homepage',
            moduleFilter: 'news',
        );

        self::assertSame('footer', $placement->areaName);
        self::assertSame('newsletter', $placement->widgetName);
        self::assertSame(10, $placement->weight);
        self::assertSame($props, $placement->props);
        self::assertSame('compact', $placement->variant);
        self::assertSame('homepage', $placement->pageFilter);
        self::assertSame('news', $placement->moduleFilter);
    }

    #[Test]
    public function propsArrayIsPreservedIncludingNestedArrays(): void
    {
        $props = [
            'simple' => 'value',
            'count' => 5,
            'nested' => ['key' => 'val', 'deep' => ['a', 'b']],
        ];

        $placement = new WidgetPlacement(
            areaName: 'header',
            widgetName: 'search',
            props: $props,
        );

        self::assertSame($props, $placement->props);
        self::assertSame('val', $placement->props['nested']['key']);
        self::assertSame(['a', 'b'], $placement->props['nested']['deep']);
    }

    #[Test]
    public function isReadonlyClass(): void
    {
        $ref = new \ReflectionClass(WidgetPlacement::class);
        self::assertTrue($ref->isReadOnly());
    }
}
