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

namespace Xmf\Test\Presentation\Widget\Admin;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Presentation\Widget\Admin\WidgetCatalog;
use Xmf\Presentation\Widget\PropDefinition;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\WidgetAssetDef;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetRegistry;
use Xmf\Presentation\Widget\WidgetVariantDef;

#[CoversClass(WidgetCatalog::class)]
final class WidgetCatalogTest extends TestCase
{
    private WidgetRegistry $registry;
    private WidgetCatalog $catalog;

    protected function setUp(): void
    {
        $this->registry = new WidgetRegistry(Container::getInstance());
        $this->catalog  = new WidgetCatalog($this->registry);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeDefinition(
        string $name = 'test-widget',
        string $title = 'Test Widget',
        string $category = 'content',
        string $description = 'A test widget',
        ?int $cacheTtl = null,
        bool $apiEnabled = false,
        bool $isLazy = false,
        ?string $class = null,
        ?string $manifestPath = null,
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
            template: null,
            description: $description,
            class: $class,
            manifestPath: $manifestPath,
            dataProviderClass: null,
            schema: $schema ?? new PropSchema(),
            variants: $variants,
            assets: $assets,
            cacheTags: $cacheTags,
            visibilityGroups: $visibilityGroups,
            isLazy: $isLazy,
            apiEnabled: $apiEnabled,
        );
    }

    // -----------------------------------------------------------------------
    // buildTable()
    // -----------------------------------------------------------------------

    #[Test]
    public function buildTableReturnsRowsWithExpectedKeys(): void
    {
        $def = $this->makeDefinition(
            name: 'hero-widget',
            title: 'Hero Banner',
            category: 'layout',
            description: 'A hero banner widget',
            cacheTtl: 300,
            apiEnabled: true,
            isLazy: false,
            manifestPath: '/some/path/widget.json',
        );
        $this->registry->register($def);

        $rows = $this->catalog->buildTable();

        self::assertCount(1, $rows);
        $row = $rows[0];

        self::assertArrayHasKey('name', $row);
        self::assertArrayHasKey('title', $row);
        self::assertArrayHasKey('category', $row);
        self::assertArrayHasKey('description', $row);
        self::assertArrayHasKey('propCount', $row);
        self::assertArrayHasKey('variantCount', $row);
        self::assertArrayHasKey('cacheTtl', $row);
        self::assertArrayHasKey('apiEnabled', $row);
        self::assertArrayHasKey('isLazy', $row);
        self::assertArrayHasKey('isClassBased', $row);
        self::assertArrayHasKey('isManifestBased', $row);

        self::assertSame('hero-widget', $row['name']);
        self::assertSame('Hero Banner', $row['title']);
        self::assertSame('layout', $row['category']);
        self::assertSame('A hero banner widget', $row['description']);
        self::assertSame(0, $row['propCount']);
        self::assertSame(0, $row['variantCount']);
        self::assertSame(300, $row['cacheTtl']);
        self::assertTrue($row['apiEnabled']);
        self::assertFalse($row['isLazy']);
        self::assertFalse($row['isClassBased']);
        self::assertTrue($row['isManifestBased']);
    }

    #[Test]
    public function buildTableOnEmptyRegistryReturnsEmptyArray(): void
    {
        $rows = $this->catalog->buildTable();

        self::assertSame([], $rows);
    }

    #[Test]
    public function buildTableReturnsOneRowPerRegisteredWidget(): void
    {
        $this->registry->register($this->makeDefinition(name: 'widget-a'));
        $this->registry->register($this->makeDefinition(name: 'widget-b'));
        $this->registry->register($this->makeDefinition(name: 'widget-c'));

        $rows = $this->catalog->buildTable();

        self::assertCount(3, $rows);
        $names = array_column($rows, 'name');
        self::assertContains('widget-a', $names);
        self::assertContains('widget-b', $names);
        self::assertContains('widget-c', $names);
    }

    #[Test]
    public function buildTableReflectsPropCountFromSchema(): void
    {
        // Build a schema with 2 prop definitions via fromManifest
        $schema = PropSchema::fromManifest([
            'limit' => ['type' => 'int', 'default' => 10, 'label' => 'Limit'],
            'title' => ['type' => 'string', 'default' => '', 'label' => 'Title'],
        ]);

        $def = $this->makeDefinition(name: 'schema-widget', schema: $schema);
        $this->registry->register($def);

        $rows = $this->catalog->buildTable();

        self::assertCount(1, $rows);
        self::assertSame(2, $rows[0]['propCount']);
    }

    #[Test]
    public function buildTableReflectsVariantCount(): void
    {
        $variants = [
            new WidgetVariantDef(name: 'grid', template: 'grid.tpl'),
            new WidgetVariantDef(name: 'list', template: 'list.tpl'),
        ];
        $def = $this->makeDefinition(name: 'variant-widget', variants: $variants);
        $this->registry->register($def);

        $rows = $this->catalog->buildTable();

        self::assertCount(1, $rows);
        self::assertSame(2, $rows[0]['variantCount']);
    }

    // -----------------------------------------------------------------------
    // byCategory()
    // -----------------------------------------------------------------------

    #[Test]
    public function byCategoryGroupsRowsByCategory(): void
    {
        $this->registry->register($this->makeDefinition(name: 'layout-1', category: 'layout'));
        $this->registry->register($this->makeDefinition(name: 'content-1', category: 'content'));
        $this->registry->register($this->makeDefinition(name: 'layout-2', category: 'layout'));

        $grouped = $this->catalog->byCategory();

        self::assertArrayHasKey('layout', $grouped);
        self::assertArrayHasKey('content', $grouped);
        self::assertCount(2, $grouped['layout']);
        self::assertCount(1, $grouped['content']);
    }

    #[Test]
    public function byCategoryIsSortedByKey(): void
    {
        $this->registry->register($this->makeDefinition(name: 'z-widget', category: 'zebra'));
        $this->registry->register($this->makeDefinition(name: 'a-widget', category: 'alpha'));
        $this->registry->register($this->makeDefinition(name: 'm-widget', category: 'micro'));

        $grouped = $this->catalog->byCategory();

        $keys = array_keys($grouped);
        self::assertSame(['alpha', 'micro', 'zebra'], $keys);
    }

    #[Test]
    public function byCategoryRowsHaveExpectedKeys(): void
    {
        $this->registry->register($this->makeDefinition(name: 'sidebar-1', category: 'sidebar'));

        $grouped = $this->catalog->byCategory();

        self::assertArrayHasKey('sidebar', $grouped);
        $row = $grouped['sidebar'][0];
        self::assertArrayHasKey('name', $row);
        self::assertArrayHasKey('title', $row);
        self::assertArrayHasKey('category', $row);
        self::assertArrayHasKey('propCount', $row);
        self::assertArrayHasKey('variantCount', $row);
        self::assertArrayHasKey('isClassBased', $row);
        self::assertArrayHasKey('isManifestBased', $row);
    }

    #[Test]
    public function byCategoryWithMultipleWidgetsDifferentCategories(): void
    {
        $this->registry->register($this->makeDefinition(name: 'nav-1', category: 'navigation'));
        $this->registry->register($this->makeDefinition(name: 'nav-2', category: 'navigation'));
        $this->registry->register($this->makeDefinition(name: 'nav-3', category: 'navigation'));
        $this->registry->register($this->makeDefinition(name: 'util-1', category: 'utility'));

        $grouped = $this->catalog->byCategory();

        self::assertCount(2, $grouped);
        self::assertCount(3, $grouped['navigation']);
        self::assertCount(1, $grouped['utility']);

        // Verify sorted alphabetically
        self::assertSame(['navigation', 'utility'], array_keys($grouped));
    }

    // -----------------------------------------------------------------------
    // detail()
    // -----------------------------------------------------------------------

    #[Test]
    public function detailReturnsFullInfoWithPropSchemaVariantsAndAssets(): void
    {
        $schema = PropSchema::fromManifest([
            'color' => ['type' => 'string', 'default' => 'blue', 'label' => 'Color'],
        ]);
        $variants = [
            new WidgetVariantDef(name: 'compact', template: 'compact.tpl', defaultProps: ['color' => 'red']),
        ];
        $assets = [
            new WidgetAssetDef(css: 'widget.css', js: 'widget.js', position: 'head', variant: null),
        ];
        $def = $this->makeDefinition(
            name: 'detail-widget',
            title: 'Detail Widget',
            category: 'content',
            description: 'A detailed widget',
            cacheTtl: 600,
            apiEnabled: true,
            isLazy: true,
            manifestPath: '/path/widget.json',
            schema: $schema,
            variants: $variants,
            assets: $assets,
            cacheTags: ['widget', 'content'],
            visibilityGroups: [1, 3],
        );
        $this->registry->register($def);

        $result = $this->catalog->detail('detail-widget');

        self::assertNotNull($result);

        // Base row keys
        self::assertSame('detail-widget', $result['name']);
        self::assertSame('Detail Widget', $result['title']);
        self::assertSame('content', $result['category']);
        self::assertSame('A detailed widget', $result['description']);
        self::assertSame(1, $result['propCount']);
        self::assertSame(1, $result['variantCount']);
        self::assertSame(600, $result['cacheTtl']);
        self::assertTrue($result['apiEnabled']);
        self::assertTrue($result['isLazy']);
        self::assertFalse($result['isClassBased']);
        self::assertTrue($result['isManifestBased']);

        // Extended detail keys
        self::assertArrayHasKey('propSchema', $result);
        self::assertArrayHasKey('variants', $result);
        self::assertArrayHasKey('assets', $result);
        self::assertArrayHasKey('cacheTags', $result);
        self::assertArrayHasKey('visibilityGroups', $result);

        // propSchema structure
        self::assertIsArray($result['propSchema']);
        self::assertArrayHasKey('color', $result['propSchema']);

        // variants structure
        self::assertCount(1, $result['variants']);
        $variant = $result['variants'][0];
        self::assertSame('compact', $variant['name']);
        self::assertSame('compact.tpl', $variant['template']);
        self::assertSame(['color' => 'red'], $variant['defaultProps']);

        // assets structure
        self::assertCount(1, $result['assets']);
        $asset = $result['assets'][0];
        self::assertSame('widget.css', $asset['css']);
        self::assertSame('widget.js', $asset['js']);
        self::assertSame('head', $asset['position']);
        self::assertNull($asset['variant']);

        // cacheTags and visibilityGroups
        self::assertSame(['widget', 'content'], $result['cacheTags']);
        self::assertSame([1, 3], $result['visibilityGroups']);
    }

    #[Test]
    public function detailReturnsNullForUnknownName(): void
    {
        $result = $this->catalog->detail('nonexistent-widget');

        self::assertNull($result);
    }

    #[Test]
    public function detailForWidgetWithNoVariantsOrAssetsReturnsEmptyCollections(): void
    {
        $def = $this->makeDefinition(name: 'bare-widget');
        $this->registry->register($def);

        $result = $this->catalog->detail('bare-widget');

        self::assertNotNull($result);
        self::assertSame([], $result['variants']);
        self::assertSame([], $result['assets']);
        self::assertSame([], $result['cacheTags']);
        self::assertSame([], $result['visibilityGroups']);
        self::assertSame([], $result['propSchema']);
    }

    #[Test]
    public function detailForClassBasedWidgetReflectsIsClassBased(): void
    {
        $def = $this->makeDefinition(
            name: 'class-widget',
            class: \stdClass::class,
        );
        $this->registry->register($def);

        $result = $this->catalog->detail('class-widget');

        self::assertNotNull($result);
        self::assertTrue($result['isClassBased']);
        self::assertFalse($result['isManifestBased']);
    }
}
