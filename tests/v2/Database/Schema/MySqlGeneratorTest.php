<?php

declare(strict_types=1);

namespace Xmf\Test\Database\Schema;

use PHPUnit\Framework\TestCase;
use Xmf\Database\Schema\Blueprint;
use Xmf\Database\Schema\MySqlGenerator;

/**
 * @covers \Xmf\Database\Schema\MySqlGenerator
 * @covers \Xmf\Database\Schema\Blueprint
 * @covers \Xmf\Database\Schema\ColumnDefinition
 * @covers \Xmf\Database\Schema\IndexDefinition
 */
final class MySqlGeneratorTest extends TestCase
{
    private MySqlGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new MySqlGenerator();
    }

    // ---------------------------------------------------------------
    // CREATE TABLE
    // ---------------------------------------------------------------

    public function testCreateTableBasic(): void
    {
        $bp = new Blueprint();
        $bp->id();
        $bp->string('title', 255);

        $sql = $this->generator->createTable('xmf_articles', $bp);

        self::assertStringContainsString('CREATE TABLE `xmf_articles`', $sql);
        self::assertStringContainsString('`id` INT UNSIGNED NOT NULL AUTO_INCREMENT', $sql);
        self::assertStringContainsString('`title` VARCHAR(255) NOT NULL', $sql);
        self::assertStringContainsString('PRIMARY KEY (`id`)', $sql);
        self::assertStringContainsString('ENGINE=InnoDB DEFAULT CHARSET=utf8mb4', $sql);
    }

    public function testCreateTableWithAllColumnTypes(): void
    {
        $bp = new Blueprint();
        $bp->id();
        $bp->string('name');
        $bp->text('body');
        $bp->integer('count');
        $bp->boolean('active');
        $bp->json('settings');
        $bp->timestamp('created_at');

        $sql = $this->generator->createTable('test', $bp);

        self::assertStringContainsString('`name` VARCHAR(191) NOT NULL', $sql);
        self::assertStringContainsString('`body` TEXT NOT NULL', $sql);
        self::assertStringContainsString('`count` INT NOT NULL', $sql);
        self::assertStringContainsString('`active` TINYINT(1) NOT NULL', $sql);
        self::assertStringContainsString('`settings` JSON NOT NULL', $sql);
        self::assertStringContainsString('`created_at` TIMESTAMP NOT NULL', $sql);
    }

    public function testCreateTableWithNullableColumn(): void
    {
        $bp = new Blueprint();
        $bp->id();
        $bp->string('subtitle')->nullable();

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('`subtitle` VARCHAR(191) NULL', $sql);
    }

    public function testCreateTableWithDefaultValue(): void
    {
        $bp = new Blueprint();
        $bp->id();
        $bp->integer('status')->default(0);
        $bp->string('role')->default('user');
        $bp->boolean('active')->default(true);

        $sql = $this->generator->createTable('test', $bp);

        self::assertStringContainsString("`status` INT NOT NULL DEFAULT 0", $sql);
        self::assertStringContainsString("`role` VARCHAR(191) NOT NULL DEFAULT 'user'", $sql);
        self::assertStringContainsString('`active` TINYINT(1) NOT NULL DEFAULT 1', $sql);
    }

    public function testCreateTableWithDefaultExpression(): void
    {
        $bp = new Blueprint();
        $bp->id();
        $bp->timestamp('created_at')->defaultExpression('CURRENT_TIMESTAMP');

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP', $sql);
    }

    public function testCreateTableWithUnsignedColumn(): void
    {
        $bp = new Blueprint();
        $bp->id();
        $bp->integer('weight', unsigned: true);

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('`weight` INT UNSIGNED NOT NULL', $sql);
    }

    public function testCreateTableWithIndexes(): void
    {
        $bp = new Blueprint();
        $bp->id();
        $bp->integer('status');
        $bp->string('email');
        $bp->index(['status'], 'idx_status');
        $bp->unique(['email'], 'uq_email');

        $sql = $this->generator->createTable('test', $bp);

        self::assertStringContainsString('KEY `idx_status` (`status`)', $sql);
        self::assertStringContainsString('UNIQUE KEY `uq_email` (`email`)', $sql);
    }

    public function testCreateTableWithCompositeIndex(): void
    {
        $bp = new Blueprint();
        $bp->id();
        $bp->integer('category_id');
        $bp->integer('status');
        $bp->index(['category_id', 'status'], 'idx_cat_status');

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('KEY `idx_cat_status` (`category_id`, `status`)', $sql);
    }

    public function testCreateTableWithNullDefault(): void
    {
        $bp = new Blueprint();
        $bp->id();
        $bp->string('deleted_at')->nullable()->default(null);

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('`deleted_at` VARCHAR(191) NULL DEFAULT NULL', $sql);
    }

    // ---------------------------------------------------------------
    // ALTER TABLE
    // ---------------------------------------------------------------

    public function testAlterTableAddColumn(): void
    {
        $bp = new Blueprint();
        $bp->string('subtitle')->nullable();

        $statements = $this->generator->alterTable('xmf_articles', $bp);

        self::assertCount(1, $statements);
        self::assertStringContainsString('ALTER TABLE `xmf_articles`', $statements[0]);
        self::assertStringContainsString('ADD COLUMN `subtitle` VARCHAR(191) NULL', $statements[0]);
    }

    public function testAlterTableDropColumn(): void
    {
        $bp = new Blueprint();
        $bp->dropColumn('old_field');

        $statements = $this->generator->alterTable('test', $bp);

        self::assertCount(1, $statements);
        self::assertStringContainsString('DROP COLUMN `old_field`', $statements[0]);
    }

    public function testAlterTableAddAndDropInSameStatement(): void
    {
        $bp = new Blueprint();
        $bp->string('new_field');
        $bp->dropColumn('old_field');

        $statements = $this->generator->alterTable('test', $bp);

        self::assertCount(1, $statements);
        self::assertStringContainsString('ADD COLUMN `new_field`', $statements[0]);
        self::assertStringContainsString('DROP COLUMN `old_field`', $statements[0]);
    }

    public function testAlterTableAddIndex(): void
    {
        $bp = new Blueprint();
        $bp->index(['category_id'], 'idx_category');

        $statements = $this->generator->alterTable('test', $bp);

        self::assertCount(1, $statements);
        self::assertStringContainsString('ADD KEY `idx_category` (`category_id`)', $statements[0]);
    }

    public function testAlterTableColumnsAndIndexes(): void
    {
        $bp = new Blueprint();
        $bp->integer('sort_order')->default(0);
        $bp->index(['sort_order'], 'idx_sort');

        $statements = $this->generator->alterTable('test', $bp);

        // Column changes in one ALTER, index in another
        self::assertCount(2, $statements);
        self::assertStringContainsString('ADD COLUMN `sort_order`', $statements[0]);
        self::assertStringContainsString('ADD KEY `idx_sort`', $statements[1]);
    }

    public function testAlterTableEmptyBlueprint(): void
    {
        $bp = new Blueprint();
        $statements = $this->generator->alterTable('test', $bp);
        self::assertSame([], $statements);
    }

    // ---------------------------------------------------------------
    // Type resolution
    // ---------------------------------------------------------------

    public function testTypeResolutionDecimal(): void
    {
        $bp = new Blueprint();
        $bp->column('decimal', 'price', 10);

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('`price` DECIMAL(10,2) NOT NULL', $sql);
    }

    public function testTypeResolutionBigint(): void
    {
        $bp = new Blueprint();
        $bp->column('bigint', 'big_number');

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('`big_number` BIGINT NOT NULL', $sql);
    }

    public function testTypeResolutionMediumtext(): void
    {
        $bp = new Blueprint();
        $bp->column('mediumtext', 'content');

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('`content` MEDIUMTEXT NOT NULL', $sql);
    }

    public function testTypeResolutionBoolAlias(): void
    {
        $bp = new Blueprint();
        $bp->column('bool', 'flag');

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('`flag` TINYINT(1) NOT NULL', $sql);
    }

    public function testTypeResolutionStringAlias(): void
    {
        $bp = new Blueprint();
        $bp->column('string', 'label', 100);

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('`label` VARCHAR(100) NOT NULL', $sql);
    }

    // ---------------------------------------------------------------
    // Edge cases
    // ---------------------------------------------------------------

    public function testBacktickEscapingInIdentifiers(): void
    {
        $bp = new Blueprint();
        $bp->string('col`name');

        $sql = $this->generator->createTable('tbl`test', $bp);
        self::assertStringContainsString('`col``name`', $sql);
        self::assertStringContainsString('`tbl``test`', $sql);
    }

    public function testSingleQuoteEscapingInDefaultValues(): void
    {
        $bp = new Blueprint();
        $bp->string('note')->default("it's");

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString("DEFAULT 'it''s'", $sql);
    }

    public function testBoolDefaultFalse(): void
    {
        $bp = new Blueprint();
        $bp->boolean('flag')->default(false);

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('DEFAULT 0', $sql);
    }

    public function testFloatDefault(): void
    {
        $bp = new Blueprint();
        $bp->column('float', 'rate')->default(0.05);

        $sql = $this->generator->createTable('test', $bp);
        self::assertStringContainsString('DEFAULT 0.05', $sql);
    }

    // ---------------------------------------------------------------
    // Realistic migration scenario
    // ---------------------------------------------------------------

    public function testRealisticBlogPostTable(): void
    {
        $bp = new Blueprint();
        $bp->id('post_id');
        $bp->integer('category_id', unsigned: true);
        $bp->integer('uid', unsigned: true);
        $bp->string('title', 255);
        $bp->string('short_url', 191)->nullable();
        $bp->text('body');
        $bp->integer('status')->unsigned()->default(0);
        $bp->integer('weight')->default(0);
        $bp->integer('date_created', unsigned: true);
        $bp->integer('date_updated', unsigned: true);
        $bp->boolean('comments_enabled')->default(true);
        $bp->index(['category_id'], 'idx_category');
        $bp->index(['uid'], 'idx_author');
        $bp->index(['status', 'date_created'], 'idx_status_date');
        $bp->unique(['short_url'], 'uq_short_url');

        $sql = $this->generator->createTable('xmf_blog_posts', $bp);

        // Verify structure
        self::assertStringContainsString('CREATE TABLE `xmf_blog_posts`', $sql);
        self::assertStringContainsString('PRIMARY KEY (`post_id`)', $sql);
        self::assertStringContainsString('KEY `idx_category` (`category_id`)', $sql);
        self::assertStringContainsString('KEY `idx_author` (`uid`)', $sql);
        self::assertStringContainsString('KEY `idx_status_date` (`status`, `date_created`)', $sql);
        self::assertStringContainsString('UNIQUE KEY `uq_short_url` (`short_url`)', $sql);
        self::assertStringContainsString('ENGINE=InnoDB DEFAULT CHARSET=utf8mb4', $sql);
    }
}
