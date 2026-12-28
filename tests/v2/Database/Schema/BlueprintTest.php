<?php

declare(strict_types=1);

namespace Xmf\Test\Database\Schema;

use PHPUnit\Framework\TestCase;
use Xmf\Database\Schema\Blueprint;
use Xmf\Database\Schema\ColumnDefinition;
use Xmf\Database\Schema\IndexDefinition;

/**
 * @covers \Xmf\Database\Schema\Blueprint
 * @covers \Xmf\Database\Schema\ColumnDefinition
 * @covers \Xmf\Database\Schema\IndexDefinition
 */
final class BlueprintTest extends TestCase
{
    // ---------------------------------------------------------------
    // Column shortcuts
    // ---------------------------------------------------------------

    public function testIdCreatesAutoIncrementPrimaryKey(): void
    {
        $bp = new Blueprint();
        $col = $bp->id();

        self::assertInstanceOf(ColumnDefinition::class, $col);
        self::assertSame('id', $col->getName());
        self::assertSame('int', $col->getType());
        self::assertTrue($col->isUnsigned());
        self::assertTrue($col->isAutoIncrement());
        self::assertTrue($col->isPrimary());
    }

    public function testIdWithCustomName(): void
    {
        $bp = new Blueprint();
        $col = $bp->id('post_id');
        self::assertSame('post_id', $col->getName());
    }

    public function testIntegerColumn(): void
    {
        $bp = new Blueprint();
        $col = $bp->integer('status');

        self::assertSame('status', $col->getName());
        self::assertSame('int', $col->getType());
        self::assertFalse($col->isUnsigned());
    }

    public function testIntegerColumnUnsigned(): void
    {
        $bp = new Blueprint();
        $col = $bp->integer('weight', unsigned: true);
        self::assertTrue($col->isUnsigned());
    }

    public function testStringColumn(): void
    {
        $bp = new Blueprint();
        $col = $bp->string('title', 255);

        self::assertSame('title', $col->getName());
        self::assertSame('varchar', $col->getType());
        self::assertSame(255, $col->getLength());
    }

    public function testStringColumnDefaultLength(): void
    {
        $bp = new Blueprint();
        $col = $bp->string('slug');
        self::assertSame(191, $col->getLength());
    }

    public function testTextColumn(): void
    {
        $bp = new Blueprint();
        $col = $bp->text('body');

        self::assertSame('body', $col->getName());
        self::assertSame('text', $col->getType());
        self::assertNull($col->getLength());
    }

    public function testBooleanColumn(): void
    {
        $bp = new Blueprint();
        $col = $bp->boolean('active');
        self::assertSame('boolean', $col->getType());
    }

    public function testJsonColumn(): void
    {
        $bp = new Blueprint();
        $col = $bp->json('settings');
        self::assertSame('json', $col->getType());
    }

    public function testTimestampColumn(): void
    {
        $bp = new Blueprint();
        $col = $bp->timestamp('created_at');
        self::assertSame('timestamp', $col->getType());
    }

    public function testGenericColumn(): void
    {
        $bp = new Blueprint();
        $col = $bp->column('decimal', 'price', 10);

        self::assertSame('decimal', $col->getType());
        self::assertSame('price', $col->getName());
        self::assertSame(10, $col->getLength());
    }

    // ---------------------------------------------------------------
    // Column modifiers (fluent chaining)
    // ---------------------------------------------------------------

    public function testColumnNullable(): void
    {
        $bp = new Blueprint();
        $col = $bp->string('subtitle')->nullable();

        self::assertTrue($col->isNullable());
    }

    public function testColumnDefault(): void
    {
        $bp = new Blueprint();
        $col = $bp->integer('status')->default(0);

        self::assertTrue($col->hasDefault());
        self::assertSame(0, $col->getDefault());
        self::assertNull($col->getDefaultExpression());
    }

    public function testColumnDefaultExpression(): void
    {
        $bp = new Blueprint();
        $col = $bp->timestamp('created_at')->defaultExpression('CURRENT_TIMESTAMP');

        self::assertTrue($col->hasDefault());
        self::assertSame('CURRENT_TIMESTAMP', $col->getDefaultExpression());
        self::assertNull($col->getDefault());
    }

    public function testDefaultExpressionOverridesLiteralDefault(): void
    {
        $bp = new Blueprint();
        $col = $bp->string('name')->default('foo')->defaultExpression('UUID()');

        self::assertSame('UUID()', $col->getDefaultExpression());
        self::assertNull($col->getDefault());
    }

    public function testLiteralDefaultOverridesExpression(): void
    {
        $bp = new Blueprint();
        $col = $bp->string('name')->defaultExpression('UUID()')->default('bar');

        self::assertSame('bar', $col->getDefault());
        self::assertNull($col->getDefaultExpression());
    }

    public function testNoDefaultByDefault(): void
    {
        $bp = new Blueprint();
        $col = $bp->string('title');

        self::assertFalse($col->hasDefault());
    }

    // ---------------------------------------------------------------
    // Index shortcuts
    // ---------------------------------------------------------------

    public function testAddIndex(): void
    {
        $bp = new Blueprint();
        $bp->index(['status'], 'idx_status');

        $indexes = $bp->indexes();
        self::assertCount(1, $indexes);
        self::assertSame('idx_status', $indexes[0]->name);
        self::assertSame(['status'], $indexes[0]->columns);
        self::assertFalse($indexes[0]->unique);
        self::assertFalse($indexes[0]->primary);
    }

    public function testAddIndexAutoName(): void
    {
        $bp = new Blueprint();
        $bp->index(['category_id', 'status']);

        $indexes = $bp->indexes();
        self::assertSame('idx_category_id_status', $indexes[0]->name);
    }

    public function testAddUniqueIndex(): void
    {
        $bp = new Blueprint();
        $bp->unique(['email'], 'uq_email');

        $indexes = $bp->indexes();
        self::assertTrue($indexes[0]->unique);
        self::assertFalse($indexes[0]->primary);
    }

    public function testAddUniqueAutoName(): void
    {
        $bp = new Blueprint();
        $bp->unique(['slug']);

        self::assertSame('uq_slug', $bp->indexes()[0]->name);
    }

    public function testAddPrimaryKey(): void
    {
        $bp = new Blueprint();
        $bp->primary(['id', 'version'], 'pk_composite');

        $indexes = $bp->indexes();
        self::assertTrue($indexes[0]->primary);
    }

    // ---------------------------------------------------------------
    // Drop operations
    // ---------------------------------------------------------------

    public function testDropColumn(): void
    {
        $bp = new Blueprint();
        $bp->dropColumn('old_field');
        $bp->dropColumn('legacy_flag');

        self::assertSame(['old_field', 'legacy_flag'], $bp->dropColumns());
    }

    // ---------------------------------------------------------------
    // Accessors
    // ---------------------------------------------------------------

    public function testColumnsReturnsAllColumns(): void
    {
        $bp = new Blueprint();
        $bp->id();
        $bp->string('title');
        $bp->text('body');

        self::assertCount(3, $bp->columns());
    }

    public function testEmptyBlueprintHasNoColumnsOrIndexes(): void
    {
        $bp = new Blueprint();
        self::assertSame([], $bp->columns());
        self::assertSame([], $bp->indexes());
        self::assertSame([], $bp->dropColumns());
    }

    // ---------------------------------------------------------------
    // IndexDefinition value object
    // ---------------------------------------------------------------

    public function testIndexDefinitionIsReadonly(): void
    {
        $idx = new IndexDefinition('idx_test', ['col1', 'col2'], unique: true);

        self::assertSame('idx_test', $idx->name);
        self::assertSame(['col1', 'col2'], $idx->columns);
        self::assertTrue($idx->unique);
        self::assertFalse($idx->primary);
    }

    public function testIndexDefinitionDefaults(): void
    {
        $idx = new IndexDefinition('idx', ['a']);

        self::assertFalse($idx->unique);
        self::assertFalse($idx->primary);
    }
}
