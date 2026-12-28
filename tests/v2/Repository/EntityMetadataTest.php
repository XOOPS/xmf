<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Attribute\Column;
use Xmf\Attribute\Table;
use Xmf\Repository\EntityMetadata;

/**
 * Minimal test entity for EntityMetadata.
 */
#[Table('test_items')]
class TestItem
{
    #[Column('item_id', primaryKey: true, autoIncrement: true)]
    public int $id = 0;

    #[Column('item_name')]
    public string $name = '';

    #[Column] // convention: camelCase → snake_case
    public int $parentId = 0;

    #[Column]
    public string $description = '';

    #[Column('is_active')]
    public bool $isActive = true;
}

/**
 * Entity without explicit table name — tests convention.
 */
class SimpleEntity
{
    #[Column('id', primaryKey: true)]
    public int $id = 0;

    #[Column]
    public string $title = '';
}

/**
 * Tests for EntityMetadata.
 */
final class EntityMetadataTest extends TestCase
{
    protected function setUp(): void
    {
        EntityMetadata::resetCache();
    }

    public function testGetTableName(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $this->assertSame('test_items', $meta->getTableName());
    }

    public function testTableNameConvention(): void
    {
        $meta = EntityMetadata::for(SimpleEntity::class);
        $this->assertSame('simple_entity', $meta->getTableName());
    }

    public function testGetColumns(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $columns = $meta->getColumns();

        $this->assertArrayHasKey('item_id', $columns);
        $this->assertArrayHasKey('item_name', $columns);
        $this->assertArrayHasKey('parent_id', $columns);
        $this->assertArrayHasKey('description', $columns);
        $this->assertArrayHasKey('is_active', $columns);
        $this->assertCount(5, $columns);
    }

    public function testColumnPropertyMapping(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $columns = $meta->getColumns();

        $this->assertSame('id', $columns['item_id']['property']);
        $this->assertSame('name', $columns['item_name']['property']);
        $this->assertSame('parentId', $columns['parent_id']['property']);
    }

    public function testColumnTypeDetection(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $columns = $meta->getColumns();

        $this->assertSame('int', $columns['item_id']['type']);
        $this->assertSame('string', $columns['item_name']['type']);
        $this->assertSame('bool', $columns['is_active']['type']);
    }

    public function testPrimaryKey(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $this->assertSame('item_id', $meta->getPrimaryKeyColumn());
        $this->assertSame('id', $meta->getPrimaryKeyProperty());
        $this->assertTrue($meta->isPrimaryKeyAutoIncrement());
    }

    public function testPrimaryKeyNonAutoIncrement(): void
    {
        $meta = EntityMetadata::for(SimpleEntity::class);
        $this->assertSame('id', $meta->getPrimaryKeyColumn());
        $this->assertFalse($meta->isPrimaryKeyAutoIncrement());
    }

    public function testGetColumnValue(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $item = new TestItem();
        $item->name = 'Hello';
        $item->parentId = 42;

        $this->assertSame('Hello', $meta->getColumnValue($item, 'item_name'));
        $this->assertSame(42, $meta->getColumnValue($item, 'parent_id'));
        $this->assertNull($meta->getColumnValue($item, 'nonexistent'));
    }

    public function testSetColumnValue(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $item = new TestItem();

        $meta->setColumnValue($item, 'item_name', 'Updated');
        $this->assertSame('Updated', $item->name);

        $meta->setColumnValue($item, 'parent_id', 99);
        $this->assertSame(99, $item->parentId);

        // Non-existent column should be silently ignored
        $meta->setColumnValue($item, 'nonexistent', 'value');
    }

    public function testSetColumnValueCastsTypes(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $item = new TestItem();

        // String '42' should be cast to int for parent_id
        $meta->setColumnValue($item, 'parent_id', '42');
        $this->assertSame(42, $item->parentId);

        // Int should be cast to string for item_name
        $meta->setColumnValue($item, 'item_name', 123);
        $this->assertSame('123', $item->name);
    }

    public function testGetColumnForProperty(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $this->assertSame('item_id', $meta->getColumnForProperty('id'));
        $this->assertSame('parent_id', $meta->getColumnForProperty('parentId'));
        $this->assertNull($meta->getColumnForProperty('nonexistent'));
    }

    public function testHasColumn(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $this->assertTrue($meta->hasColumn('item_id'));
        $this->assertTrue($meta->hasColumn('item_name'));
        $this->assertFalse($meta->hasColumn('nonexistent'));
    }

    public function testExtractRow(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $item = new TestItem();
        $item->name = 'Test';
        $item->parentId = 5;

        $row = $meta->extractRow($item);
        $this->assertSame(0, $row['item_id']);
        $this->assertSame('Test', $row['item_name']);
        $this->assertSame(5, $row['parent_id']);
        $this->assertSame('', $row['description']);
        $this->assertTrue($row['is_active']);
    }

    public function testHydrateEntity(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $row = [
            'item_id' => '7',
            'item_name' => 'Hydrated',
            'parent_id' => '3',
            'description' => 'Some text',
            'is_active' => '1',
        ];

        /** @var TestItem $item */
        $item = $meta->hydrateEntity(TestItem::class, $row);

        $this->assertInstanceOf(TestItem::class, $item);
        $this->assertSame(7, $item->id);
        $this->assertSame('Hydrated', $item->name);
        $this->assertSame(3, $item->parentId);
        $this->assertSame('Some text', $item->description);
        $this->assertTrue($item->isActive);
    }

    public function testHydrateEntitySkipsMissingColumns(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $row = [
            'item_id' => '1',
            'item_name' => 'Partial',
        ];

        /** @var TestItem $item */
        $item = $meta->hydrateEntity(TestItem::class, $row);

        $this->assertSame(1, $item->id);
        $this->assertSame('Partial', $item->name);
        // Missing columns keep default values
        $this->assertSame(0, $item->parentId);
    }

    public function testCachingReturnsSameInstance(): void
    {
        $meta1 = EntityMetadata::for(TestItem::class);
        $meta2 = EntityMetadata::for(TestItem::class);
        $this->assertSame($meta1, $meta2);
    }

    public function testResetCacheClearsCache(): void
    {
        $meta1 = EntityMetadata::for(TestItem::class);
        EntityMetadata::resetCache();
        $meta2 = EntityMetadata::for(TestItem::class);
        $this->assertNotSame($meta1, $meta2);
    }

    public function testSnakeCaseConvention(): void
    {
        $meta = EntityMetadata::for(TestItem::class);
        $columns = $meta->getColumns();

        // 'parentId' property → 'parent_id' column
        $this->assertArrayHasKey('parent_id', $columns);
        $this->assertSame('parentId', $columns['parent_id']['property']);
    }
}
