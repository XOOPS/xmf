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

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\WidgetAssetDef;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetVariantDef;

#[CoversClass(WidgetDefinition::class)]
final class WidgetDefinitionTest extends TestCase
{
    private function makeDefinition(
        string $name = 'test-widget',
        string $title = 'Test Widget',
        string $category = 'content',
        ?int $cacheTtl = 300,
        ?string $template = 'widgets/test.tpl',
        string $description = 'A test widget',
        ?string $class = null,
        ?string $manifestPath = null,
        ?string $dataProviderClass = null,
        ?PropSchema $schema = null,
        array $variants = [],
        array $assets = [],
        array $cacheTags = [],
        array $visibilityGroups = [],
    ): WidgetDefinition {
        return new WidgetDefinition(
            name: $name,
            title: $title,
            category: $category,
            cacheTtl: $cacheTtl,
            template: $template,
            description: $description,
            class: $class,
            manifestPath: $manifestPath,
            dataProviderClass: $dataProviderClass,
            schema: $schema ?? new PropSchema(),
            variants: $variants,
            assets: $assets,
            cacheTags: $cacheTags,
            visibilityGroups: $visibilityGroups,
        );
    }

    // -----------------------------------------------------------------------
    // Constructor / property storage
    // -----------------------------------------------------------------------

    #[Test]
    public function constructorStoresAllScalarPropertiesCorrectly(): void
    {
        $schema = new PropSchema();
        $def = $this->makeDefinition(
            name: 'my-widget',
            title: 'My Widget',
            category: 'sidebar',
            cacheTtl: 600,
            template: 'widgets/my.tpl',
            description: 'Widget description',
            class: null,
            manifestPath: null,
            dataProviderClass: null,
            schema: $schema,
        );

        self::assertSame('my-widget', $def->name);
        self::assertSame('My Widget', $def->title);
        self::assertSame('sidebar', $def->category);
        self::assertSame(600, $def->cacheTtl);
        self::assertSame('widgets/my.tpl', $def->template);
        self::assertSame('Widget description', $def->description);
        self::assertNull($def->class);
        self::assertNull($def->manifestPath);
        self::assertNull($def->dataProviderClass);
    }

    #[Test]
    public function constructorStoresNullableCacheTtlWhenNull(): void
    {
        $def = $this->makeDefinition(cacheTtl: null);

        self::assertNull($def->cacheTtl);
    }

    #[Test]
    public function constructorStoresNullableTemplateWhenNull(): void
    {
        $def = $this->makeDefinition(template: null);

        self::assertNull($def->template);
    }

    #[Test]
    public function constructorStoresVariantsAssetsAndCacheTags(): void
    {
        $variant = new WidgetVariantDef(name: 'grid', template: 'widgets/grid.tpl');
        $asset   = new WidgetAssetDef(css: 'widget.css');

        $def = $this->makeDefinition(
            variants: [$variant],
            assets: [$asset],
            cacheTags: ['widgets', 'content'],
            visibilityGroups: [1, 2],
        );

        self::assertSame([$variant], $def->variants);
        self::assertSame([$asset], $def->assets);
        self::assertSame(['widgets', 'content'], $def->cacheTags);
        self::assertSame([1, 2], $def->visibilityGroups);
    }

    #[Test]
    public function constructorDefaultsToEmptyArraysForCollections(): void
    {
        $def = $this->makeDefinition();

        self::assertSame([], $def->variants);
        self::assertSame([], $def->assets);
        self::assertSame([], $def->cacheTags);
        self::assertSame([], $def->visibilityGroups);
    }

    // -----------------------------------------------------------------------
    // propSchema()
    // -----------------------------------------------------------------------

    #[Test]
    public function propSchemaReturnsTheSchemaPassedToConstructor(): void
    {
        $schema = new PropSchema();
        $def    = $this->makeDefinition(schema: $schema);

        self::assertSame($schema, $def->propSchema());
    }

    // -----------------------------------------------------------------------
    // isClassBased()
    // -----------------------------------------------------------------------

    #[Test]
    public function isClassBasedReturnsTrueWhenClassIsSet(): void
    {
        $def = $this->makeDefinition(class: \stdClass::class);

        self::assertTrue($def->isClassBased());
    }

    #[Test]
    public function isClassBasedReturnsFalseWhenClassIsNull(): void
    {
        $def = $this->makeDefinition(class: null);

        self::assertFalse($def->isClassBased());
    }

    // -----------------------------------------------------------------------
    // isManifestBased()
    // -----------------------------------------------------------------------

    #[Test]
    public function isManifestBasedReturnsTrueWhenManifestPathIsSet(): void
    {
        $def = $this->makeDefinition(manifestPath: '/path/to/widget.json');

        self::assertTrue($def->isManifestBased());
    }

    #[Test]
    public function isManifestBasedReturnsFalseWhenManifestPathIsNull(): void
    {
        $def = $this->makeDefinition(manifestPath: null);

        self::assertFalse($def->isManifestBased());
    }

    // -----------------------------------------------------------------------
    // hasVariant()
    // -----------------------------------------------------------------------

    #[Test]
    public function hasVariantReturnsTrueWhenVariantExists(): void
    {
        $variant = new WidgetVariantDef(name: 'grid', template: 'widgets/grid.tpl');
        $def     = $this->makeDefinition(variants: [$variant]);

        self::assertTrue($def->hasVariant('grid'));
    }

    #[Test]
    public function hasVariantReturnsFalseWhenVariantDoesNotExist(): void
    {
        $variant = new WidgetVariantDef(name: 'list', template: 'widgets/list.tpl');
        $def     = $this->makeDefinition(variants: [$variant]);

        self::assertFalse($def->hasVariant('grid'));
    }

    #[Test]
    public function hasVariantReturnsFalseWhenVariantsIsEmpty(): void
    {
        $def = $this->makeDefinition(variants: []);

        self::assertFalse($def->hasVariant('grid'));
    }

    // -----------------------------------------------------------------------
    // variant()
    // -----------------------------------------------------------------------

    #[Test]
    public function variantReturnsMatchingWidgetVariantDef(): void
    {
        $variant = new WidgetVariantDef(name: 'grid', template: 'widgets/grid.tpl');
        $def     = $this->makeDefinition(variants: [$variant]);

        self::assertSame($variant, $def->variant('grid'));
    }

    #[Test]
    public function variantReturnsNullForNonexistentVariant(): void
    {
        $variant = new WidgetVariantDef(name: 'list', template: 'widgets/list.tpl');
        $def     = $this->makeDefinition(variants: [$variant]);

        self::assertNull($def->variant('grid'));
    }

    #[Test]
    public function variantReturnsFirstMatchWhenMultipleVariantsExist(): void
    {
        $grid      = new WidgetVariantDef(name: 'grid', template: 'widgets/grid.tpl');
        $list      = new WidgetVariantDef(name: 'list', template: 'widgets/list.tpl');
        $carousel  = new WidgetVariantDef(name: 'carousel', template: 'widgets/carousel.tpl');
        $def       = $this->makeDefinition(variants: [$grid, $list, $carousel]);

        self::assertSame($list, $def->variant('list'));
        self::assertSame($carousel, $def->variant('carousel'));
    }

    #[Test]
    public function variantReturnsNullWhenVariantsIsEmpty(): void
    {
        $def = $this->makeDefinition(variants: []);

        self::assertNull($def->variant('grid'));
    }

    // -----------------------------------------------------------------------
    // Empty collections edge cases
    // -----------------------------------------------------------------------

    #[Test]
    public function emptyVariantsAssetsCacheTagsAreStoredCorrectly(): void
    {
        $def = new WidgetDefinition(
            name: 'bare',
            title: 'Bare Widget',
            category: 'misc',
            cacheTtl: null,
            template: null,
            description: '',
            class: null,
            manifestPath: null,
            dataProviderClass: null,
            schema: new PropSchema(),
        );

        self::assertSame([], $def->variants);
        self::assertSame([], $def->assets);
        self::assertSame([], $def->cacheTags);
        self::assertSame([], $def->visibilityGroups);
        self::assertFalse($def->isClassBased());
        self::assertFalse($def->isManifestBased());
        self::assertFalse($def->hasVariant('any'));
        self::assertNull($def->variant('any'));
    }
}
