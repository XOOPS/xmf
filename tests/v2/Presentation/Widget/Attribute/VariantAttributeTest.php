<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Attribute;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\WidgetAsset;
use Xmf\Presentation\Widget\Attribute\WidgetCacheTag;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\Attribute\WidgetVisibility;

#[CoversClass(WidgetVariant::class)]
#[CoversClass(WidgetAsset::class)]
#[CoversClass(WidgetVisibility::class)]
#[CoversClass(WidgetCacheTag::class)]
final class VariantAttributeTest extends TestCase
{
    // ------------------------------------------------------------------ //
    //  WidgetVariant
    // ------------------------------------------------------------------ //

    #[Test]
    public function widgetVariantConstructionStoresProperties(): void
    {
        $variant = new WidgetVariant(
            name: 'compact',
            template: 'widgets/recent-posts-compact.tpl',
            defaultProps: ['count' => 3],
        );

        self::assertSame('compact', $variant->name);
        self::assertSame('widgets/recent-posts-compact.tpl', $variant->template);
        self::assertSame(['count' => 3], $variant->defaultProps);
    }

    #[Test]
    public function widgetVariantDefaultProps(): void
    {
        $variant = new WidgetVariant(name: 'full', template: 'widgets/full.tpl');
        self::assertSame([], $variant->defaultProps);
    }

    #[Test]
    public function widgetVariantIsReadonly(): void
    {
        $ref = new \ReflectionClass(WidgetVariant::class);
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function widgetVariantIsRepeatableOnClass(): void
    {
        $ref = new \ReflectionClass(WidgetVariant::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame(\Attribute::TARGET_CLASS, $attr->flags & \Attribute::TARGET_CLASS);
        self::assertSame(\Attribute::IS_REPEATABLE, $attr->flags & \Attribute::IS_REPEATABLE);
    }

    // ------------------------------------------------------------------ //
    //  WidgetAsset
    // ------------------------------------------------------------------ //

    #[Test]
    public function widgetAssetConstructionStoresProperties(): void
    {
        $asset = new WidgetAsset(
            css: 'widgets/recent-posts.css',
            js: 'widgets/recent-posts.js',
            position: 'head',
            variant: 'compact',
        );

        self::assertSame('widgets/recent-posts.css', $asset->css);
        self::assertSame('widgets/recent-posts.js', $asset->js);
        self::assertSame('head', $asset->position);
        self::assertSame('compact', $asset->variant);
    }

    #[Test]
    public function widgetAssetDefaultValues(): void
    {
        $asset = new WidgetAsset();

        self::assertSame('', $asset->css);
        self::assertSame('', $asset->js);
        self::assertSame('head', $asset->position);
        self::assertNull($asset->variant);
    }

    #[Test]
    public function widgetAssetIsReadonly(): void
    {
        $ref = new \ReflectionClass(WidgetAsset::class);
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function widgetAssetIsRepeatableOnClass(): void
    {
        $ref = new \ReflectionClass(WidgetAsset::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame(\Attribute::TARGET_CLASS, $attr->flags & \Attribute::TARGET_CLASS);
        self::assertSame(\Attribute::IS_REPEATABLE, $attr->flags & \Attribute::IS_REPEATABLE);
    }

    // ------------------------------------------------------------------ //
    //  WidgetVisibility
    // ------------------------------------------------------------------ //

    #[Test]
    public function widgetVisibilityConstructionStoresProperties(): void
    {
        $vis = new WidgetVisibility(groups: ['admin', 'editor']);
        self::assertSame(['admin', 'editor'], $vis->groups);
    }

    #[Test]
    public function widgetVisibilityDefaultGroups(): void
    {
        $vis = new WidgetVisibility();
        self::assertSame([], $vis->groups);
    }

    #[Test]
    public function widgetVisibilityIsReadonly(): void
    {
        $ref = new \ReflectionClass(WidgetVisibility::class);
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function widgetVisibilityTargetClassNotRepeatable(): void
    {
        $ref = new \ReflectionClass(WidgetVisibility::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame(\Attribute::TARGET_CLASS, $attr->flags);
        self::assertSame(0, $attr->flags & \Attribute::IS_REPEATABLE);
    }

    // ------------------------------------------------------------------ //
    //  WidgetCacheTag
    // ------------------------------------------------------------------ //

    #[Test]
    public function widgetCacheTagConstructionStoresTag(): void
    {
        $tag = new WidgetCacheTag(tag: 'posts');
        self::assertSame('posts', $tag->tag);
    }

    #[Test]
    public function widgetCacheTagIsReadonly(): void
    {
        $ref = new \ReflectionClass(WidgetCacheTag::class);
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function widgetCacheTagIsRepeatableOnClass(): void
    {
        $ref = new \ReflectionClass(WidgetCacheTag::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame(\Attribute::TARGET_CLASS, $attr->flags & \Attribute::TARGET_CLASS);
        self::assertSame(\Attribute::IS_REPEATABLE, $attr->flags & \Attribute::IS_REPEATABLE);
    }
}
