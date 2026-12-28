<?php

declare(strict_types=1);

namespace Xmf\Test\Blueprint;

use PHPUnit\Framework\TestCase;
use Xmf\Blueprint\BlueprintDefinition;
use Xmf\Blueprint\EntityGenerator;
use Xmf\Blueprint\TemplateEngine;
use Xmf\Convention\NamingConvention;

final class EntityGeneratorTest extends TestCase
{
    private EntityGenerator $generator;

    private NamingConvention $naming;

    protected function setUp(): void
    {
        $this->generator = new EntityGenerator(new TemplateEngine());
        $this->naming = new NamingConvention('xmfblog');
    }

    public function testGenerateEntityClassStructure(): void
    {
        $def = new BlueprintDefinition('xmfblog');
        $def->addEntity('post', [
            ['name' => 'post_id', 'type' => 'INT'],
            ['name' => 'title', 'type' => 'TXTBOX', 'maxlength' => 255],
            ['name' => 'body', 'type' => 'TXTAREA'],
            ['name' => 'status', 'type' => 'INT', 'default' => 0],
        ]);

        $code = $this->generator->generateEntity($def, 'post', $this->naming);

        self::assertStringContainsString('namespace Xmfblog;', $code);
        self::assertStringContainsString('class Post extends \XoopsObject', $code);
        self::assertStringContainsString('use ChangeTrackingTrait;', $code);
        self::assertStringContainsString("initVar('post_id', XOBJ_DTYPE_INT", $code);
        self::assertStringContainsString("initVar('title', XOBJ_DTYPE_TXTBOX", $code);
        self::assertStringContainsString("initVar('body', XOBJ_DTYPE_TXTAREA", $code);
        self::assertStringContainsString("initVar('status', XOBJ_DTYPE_INT, 0", $code);
    }

    public function testATraitThatNeedsMoreCodeIsRefusedWithAHint(): void
    {
        $def = new BlueprintDefinition('xmfblog');
        $def->addEntity('post', [
            ['name' => 'post_id', 'type' => 'INT'],
        ]);
        $def->addTraits('post', ['Xmf\Object\SeoFieldsTrait']);

        // The trait needs a method that the generated class does not have; the message names the way that works.
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Adopt FieldPreset::Seo instead');
        $this->generator->generateEntity($def, 'post', $this->naming);
    }

    public function testGenerateHandlerClassStructure(): void
    {
        $def = new BlueprintDefinition('xmfblog');
        $def->addEntity('post', [
            ['name' => 'post_id', 'type' => 'INT'],
            ['name' => 'title', 'type' => 'TXTBOX'],
            ['name' => 'body', 'type' => 'TXTAREA'],
        ]);

        $code = $this->generator->generateHandler($def, 'post', $this->naming);

        self::assertStringContainsString('namespace Xmfblog;', $code);
        self::assertStringContainsString('class PostHandler extends \XoopsPersistableObjectHandler', $code);
        self::assertStringContainsString('use HandlerTrait;', $code);
        self::assertStringContainsString("'xmfblog_post'", $code); // table name
        self::assertStringContainsString("'post_id'", $code); // primary key
        self::assertStringContainsString("'title'", $code); // name field
        self::assertStringContainsString('beforeSave', $code);
    }

    public function testGenerateHandlerCustomTable(): void
    {
        $def = new BlueprintDefinition('xmfblog');
        $def->addEntity('post', [
            ['name' => 'post_id', 'type' => 'INT'],
        ]);
        $def->setTableName('post', 'my_custom_posts');

        $code = $this->generator->generateHandler($def, 'post', $this->naming);

        self::assertStringContainsString("'my_custom_posts'", $code);
    }

    public function testGenerateHandlerNameFieldDetection(): void
    {
        $def = new BlueprintDefinition('xmfblog');
        $def->addEntity('category', [
            ['name' => 'cat_id', 'type' => 'INT'],
            ['name' => 'name', 'type' => 'TXTBOX'],
        ]);

        $code = $this->generator->generateHandler($def, 'category', $this->naming);

        // Should detect 'name' as the name field
        self::assertStringContainsString("'name'", $code);
    }

    public function testGenerateSqlCreateTable(): void
    {
        $def = new BlueprintDefinition('xmfblog');
        $def->addEntity('post', [
            ['name' => 'post_id', 'type' => 'INT'],
            ['name' => 'title', 'type' => 'TXTBOX', 'maxlength' => 200],
            ['name' => 'body', 'type' => 'TXTAREA'],
            ['name' => 'status', 'type' => 'INT', 'default' => 0],
            ['name' => 'weight', 'type' => 'INT', 'default' => 100],
        ]);

        $sql = $this->generator->generateSql($def, 'post', $this->naming);

        self::assertStringContainsString('CREATE TABLE `xmfblog_post`', $sql);
        self::assertStringContainsString('`post_id` int(11) unsigned NOT NULL AUTO_INCREMENT', $sql);
        self::assertStringContainsString('`title` varchar(200) NOT NULL', $sql);
        self::assertStringContainsString('`body` text NOT NULL', $sql);
        self::assertStringContainsString('`status` int(11) NOT NULL DEFAULT 0', $sql);
        self::assertStringContainsString('`weight` int(11) NOT NULL DEFAULT 100', $sql);
        self::assertStringContainsString('PRIMARY KEY (`post_id`)', $sql);
        self::assertStringContainsString('ENGINE=InnoDB', $sql);
    }

    public function testGenerateSqlWithStringDefault(): void
    {
        $def = new BlueprintDefinition('xmfblog');
        $def->addEntity('setting', [
            ['name' => 'setting_id', 'type' => 'INT'],
            ['name' => 'value', 'type' => 'TXTBOX', 'default' => 'none'],
        ]);

        $sql = $this->generator->generateSql($def, 'setting', $this->naming);

        self::assertStringContainsString("DEFAULT 'none'", $sql);
    }

    public function testGenerateSqlAllDtypes(): void
    {
        $def = new BlueprintDefinition('xmfblog');
        $def->addEntity('test', [
            ['name' => 'id', 'type' => 'INT'],
            ['name' => 'email', 'type' => 'EMAIL'],
            ['name' => 'url', 'type' => 'URL'],
            ['name' => 'created', 'type' => 'STIME'],
            ['name' => 'price', 'type' => 'FLOAT'],
        ]);

        $sql = $this->generator->generateSql($def, 'test', $this->naming);

        self::assertStringContainsString('`email` varchar(255)', $sql);
        self::assertStringContainsString('`url` varchar(255)', $sql);
        self::assertStringContainsString('`created` int(10)', $sql);
        self::assertStringContainsString('`price` decimal(10,2)', $sql);
    }
}
