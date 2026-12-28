<?php

declare(strict_types=1);

namespace Xmf\Test\Blueprint;

use PHPUnit\Framework\TestCase;
use Xmf\Blueprint\Blueprint;
use Xmf\Blueprint\BlueprintDefinition;
use Xmf\Convention\ConventionRegistry;

final class BlueprintTest extends TestCase
{
    private Blueprint $blueprint;

    protected function setUp(): void
    {
        $this->blueprint = new Blueprint(
            new ConventionRegistry('/tmp/modules'),
        );
    }

    private function makeDefinition(): BlueprintDefinition
    {
        $def = new BlueprintDefinition(
            moduleDirname: 'myblog',
            moduleDisplayName: 'My Blog',
            version: '1.0.0',
        );

        $def->addEntity('post', [
            ['name' => 'post_id', 'type' => 'INT'],
            ['name' => 'title', 'type' => 'TXTBOX', 'maxlength' => 255, 'required' => true],
            ['name' => 'body', 'type' => 'TXTAREA'],
            ['name' => 'status', 'type' => 'INT', 'default' => 0],
        ]);

        $def->addEntity('category', [
            ['name' => 'category_id', 'type' => 'INT'],
            ['name' => 'name', 'type' => 'TXTBOX', 'maxlength' => 100],
            ['name' => 'weight', 'type' => 'INT', 'default' => 0],
        ]);

        return $def;
    }

    public function testGenerateReturnsAllExpectedFiles(): void
    {
        $files = $this->blueprint->generate($this->makeDefinition());

        // Per-entity: entity + handler + admin page + template = 4 each × 2 entities = 8
        // Plus: autoloader, sql, language = 3
        // Total: 11
        self::assertCount(11, $files);

        // Entity files
        self::assertArrayHasKey('myblog/src/Post.php', $files);
        self::assertArrayHasKey('myblog/src/PostHandler.php', $files);
        self::assertArrayHasKey('myblog/src/Category.php', $files);
        self::assertArrayHasKey('myblog/src/CategoryHandler.php', $files);

        // Admin pages
        self::assertArrayHasKey('myblog/admin/post.php', $files);
        self::assertArrayHasKey('myblog/admin/category.php', $files);

        // Templates
        self::assertArrayHasKey('myblog/templates/admin/myblog_admin_posts.tpl', $files);
        self::assertArrayHasKey('myblog/templates/admin/myblog_admin_categorys.tpl', $files);

        // Infrastructure files
        self::assertArrayHasKey('myblog/autoload.php', $files);
        self::assertArrayHasKey('myblog/sql/mysql.sql', $files);
        self::assertArrayHasKey('myblog/language/english/admin.php', $files);
    }

    public function testAutoloaderContent(): void
    {
        $files = $this->blueprint->generate($this->makeDefinition());
        $autoloader = $files['myblog/autoload.php'];

        self::assertStringContainsString("'Myblog\\\\'", $autoloader);
        self::assertStringContainsString('spl_autoload_register', $autoloader);
        self::assertStringContainsString("__DIR__ . '/src/'", $autoloader);
    }

    public function testEntityClassContent(): void
    {
        $files = $this->blueprint->generate($this->makeDefinition());
        $entity = $files['myblog/src/Post.php'];

        self::assertStringContainsString('namespace Myblog;', $entity);
        self::assertStringContainsString('class Post extends \XoopsObject', $entity);
        self::assertStringContainsString("initVar('post_id'", $entity);
        self::assertStringContainsString("initVar('title'", $entity);
    }

    public function testHandlerClassContent(): void
    {
        $files = $this->blueprint->generate($this->makeDefinition());
        $handler = $files['myblog/src/PostHandler.php'];

        self::assertStringContainsString('namespace Myblog;', $handler);
        self::assertStringContainsString('class PostHandler extends \XoopsPersistableObjectHandler', $handler);
        self::assertStringContainsString("'myblog_post'", $handler);
    }

    public function testCombinedSql(): void
    {
        $files = $this->blueprint->generate($this->makeDefinition());
        $sql = $files['myblog/sql/mysql.sql'];

        self::assertStringContainsString('CREATE TABLE `myblog_post`', $sql);
        self::assertStringContainsString('CREATE TABLE `myblog_category`', $sql);
        self::assertStringContainsString('`post_id`', $sql);
        self::assertStringContainsString('`category_id`', $sql);
    }

    public function testCombinedLanguage(): void
    {
        $files = $this->blueprint->generate($this->makeDefinition());
        $lang = $files['myblog/language/english/admin.php'];

        self::assertStringContainsString('declare(strict_types=1)', $lang);
        self::assertStringContainsString('_AM_MYBLOG_POST_LIST', $lang);
        self::assertStringContainsString('_AM_MYBLOG_CATEGORY_LIST', $lang);
    }

    public function testGenerateToFilesystem(): void
    {
        $tmpDir = sys_get_temp_dir() . '/xmf_bp_test_' . uniqid();
        mkdir($tmpDir, 0755, true);

        try {
            $written = $this->blueprint->generateToFilesystem($this->makeDefinition(), $tmpDir);

            self::assertCount(11, $written);

            // Check that files actually exist on disk
            foreach ($written as $path) {
                self::assertFileExists($path);
            }

            // Spot check content
            $entityContent = file_get_contents($tmpDir . '/myblog/src/Post.php');
            self::assertIsString($entityContent);
            self::assertStringContainsString('class Post extends \XoopsObject', $entityContent);
        } finally {
            // Recursive cleanup
            $this->removeDir($tmpDir);
        }
    }

    public function testSingleEntityModule(): void
    {
        $def = new BlueprintDefinition('simple');
        $def->addEntity('item', [
            ['name' => 'item_id', 'type' => 'INT'],
            ['name' => 'label', 'type' => 'TXTBOX'],
        ]);

        $files = $this->blueprint->generate($def);

        // 1 entity × 4 + 3 infrastructure = 7
        self::assertCount(7, $files);
        self::assertArrayHasKey('simple/src/Item.php', $files);
        self::assertArrayHasKey('simple/src/ItemHandler.php', $files);
    }

    /**
     * Recursively remove a directory.
     */
    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = (array) scandir($dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeDir($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
