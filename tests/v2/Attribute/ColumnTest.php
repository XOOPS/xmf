<?php

declare(strict_types=1);

namespace Xmf\Test\Attribute;

use PHPUnit\Framework\TestCase;
use Xmf\Attribute\Column;
use Xmf\Attribute\Table;

/**
 * Tests for the #[Column] and #[Table] attributes.
 */
final class ColumnTest extends TestCase
{
    public function testColumnDefaults(): void
    {
        $col = new Column();
        $this->assertSame('', $col->name);
        $this->assertFalse($col->primaryKey);
        $this->assertFalse($col->autoIncrement);
    }

    public function testColumnCustomValues(): void
    {
        $col = new Column('post_id', primaryKey: true, autoIncrement: true);
        $this->assertSame('post_id', $col->name);
        $this->assertTrue($col->primaryKey);
        $this->assertTrue($col->autoIncrement);
    }

    public function testColumnIsReadonly(): void
    {
        $col = new Column('title');
        $ref = new \ReflectionClass($col);
        $this->assertTrue($ref->isReadOnly());
    }

    public function testColumnAttributeTarget(): void
    {
        $ref = new \ReflectionClass(Column::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        $this->assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        $this->assertSame(\Attribute::TARGET_PROPERTY, $attr->flags);
    }

    public function testTableDefaults(): void
    {
        $table = new Table();
        $this->assertSame('', $table->name);
    }

    public function testTableCustomName(): void
    {
        $table = new Table('xmfblog_posts');
        $this->assertSame('xmfblog_posts', $table->name);
    }

    public function testTableIsReadonly(): void
    {
        $table = new Table();
        $ref = new \ReflectionClass($table);
        $this->assertTrue($ref->isReadOnly());
    }

    public function testTableAttributeTarget(): void
    {
        $ref = new \ReflectionClass(Table::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        $this->assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        $this->assertSame(\Attribute::TARGET_CLASS, $attr->flags);
    }
}
