<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\AssetCollector;
use Xmf\Presentation\Widget\WidgetAssetDef;

#[CoversClass(AssetCollector::class)]
final class AssetCollectorTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Tests
    // -----------------------------------------------------------------------

    #[Test]
    public function collectAddsCssFromWidgetAssetDef(): void
    {
        $collector = new AssetCollector();
        $collector->collect([new WidgetAssetDef(css: 'widget.css')]);

        self::assertSame(['widget.css'], $collector->getCss());
    }

    #[Test]
    public function collectAddsJsToHeadByDefault(): void
    {
        $collector = new AssetCollector();
        $collector->collect([new WidgetAssetDef(js: 'widget.js')]);

        self::assertSame(['widget.js'], $collector->getJsHead());
        self::assertSame([], $collector->getJsFooter());
    }

    #[Test]
    public function collectAddsJsToFooterWhenPositionIsFooter(): void
    {
        $collector = new AssetCollector();
        $collector->collect([new WidgetAssetDef(js: 'widget.js', position: 'footer')]);

        self::assertSame([], $collector->getJsHead());
        self::assertSame(['widget.js'], $collector->getJsFooter());
    }

    #[Test]
    public function deduplicationSameCssAddedTwiceAppearsOnceInGetCss(): void
    {
        $collector = new AssetCollector();
        $collector->collect([
            new WidgetAssetDef(css: 'shared.css'),
            new WidgetAssetDef(css: 'shared.css'),
        ]);

        self::assertSame(['shared.css'], $collector->getCss());
    }

    #[Test]
    public function deduplicationSameJsAddedTwiceAppearsOnce(): void
    {
        $collector = new AssetCollector();
        $collector->collect([
            new WidgetAssetDef(js: 'shared.js'),
            new WidgetAssetDef(js: 'shared.js'),
        ]);

        self::assertSame(['shared.js'], $collector->getJsHead());
    }

    #[Test]
    public function resetClearsAllCollectedAssets(): void
    {
        $collector = new AssetCollector();
        $collector->collect([
            new WidgetAssetDef(css: 'widget.css', js: 'head.js'),
            new WidgetAssetDef(js: 'footer.js', position: 'footer'),
        ]);

        $collector->reset();

        self::assertSame([], $collector->getCss());
        self::assertSame([], $collector->getJsHead());
        self::assertSame([], $collector->getJsFooter());
        self::assertSame([], $collector->getJs());
    }

    #[Test]
    public function variantFilteringCollectWithVariantGridSkipsAssetsWithVariantCarousel(): void
    {
        $collector = new AssetCollector();
        $collector->collect(
            [
                new WidgetAssetDef(css: 'grid.css', variant: 'grid'),
                new WidgetAssetDef(css: 'carousel.css', variant: 'carousel'),
            ],
            'grid',
        );

        self::assertSame(['grid.css'], $collector->getCss());
    }

    #[Test]
    public function variantFilteringCollectWithNullVariantIncludesAssetsWithNullVariant(): void
    {
        $collector = new AssetCollector();
        $collector->collect(
            [
                new WidgetAssetDef(css: 'base.css', variant: null),
                new WidgetAssetDef(css: 'grid.css', variant: 'grid'),
            ],
            null,
        );

        // Only null-variant asset should be included; 'grid' variant is skipped
        self::assertSame(['base.css'], $collector->getCss());
    }

    #[Test]
    public function getJsReturnsMergedHeadAndFooter(): void
    {
        $collector = new AssetCollector();
        $collector->collect([
            new WidgetAssetDef(js: 'head.js', position: 'head'),
            new WidgetAssetDef(js: 'footer.js', position: 'footer'),
        ]);

        self::assertSame(['head.js', 'footer.js'], $collector->getJs());
    }
}
