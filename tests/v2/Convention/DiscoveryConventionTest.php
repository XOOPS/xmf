<?php

declare(strict_types=1);

namespace Xmf\Test\Convention;

use PHPUnit\Framework\TestCase;
use Xmf\Convention\DiscoveryConvention;
use Xmf\Convention\NamingConvention;

final class DiscoveryConventionTest extends TestCase
{
    private DiscoveryConvention $discovery;

    protected function setUp(): void
    {
        $this->discovery = new DiscoveryConvention('/modules/xmfblog');
    }

    public function testSrcPath(): void
    {
        self::assertSame('/modules/xmfblog/src', $this->discovery->srcPath());
    }

    public function testEntityPath(): void
    {
        self::assertSame('/modules/xmfblog/src/Post.php', $this->discovery->entityPath('Post'));
    }

    public function testHandlerPath(): void
    {
        self::assertSame('/modules/xmfblog/src/PostHandler.php', $this->discovery->handlerPath('Post'));
    }

    public function testTemplatesPath(): void
    {
        self::assertSame('/modules/xmfblog/templates', $this->discovery->templatesPath());
    }

    public function testTemplatePath(): void
    {
        self::assertSame(
            '/modules/xmfblog/templates/xmfblog_index.tpl',
            $this->discovery->templatePath('index'),
        );
    }

    public function testTemplatePathWithPrefix(): void
    {
        self::assertSame(
            '/modules/xmfblog/templates/admin/xmfblog_admin_posts.tpl',
            $this->discovery->templatePath('posts', 'admin'),
        );
    }

    public function testAdminPath(): void
    {
        self::assertSame('/modules/xmfblog/admin', $this->discovery->adminPath());
    }

    public function testAdminPagePath(): void
    {
        self::assertSame('/modules/xmfblog/admin/post.php', $this->discovery->adminPagePath('post.php'));
    }

    public function testSqlPath(): void
    {
        self::assertSame('/modules/xmfblog/sql', $this->discovery->sqlPath());
    }

    public function testLanguagePath(): void
    {
        self::assertSame('/modules/xmfblog/language/english', $this->discovery->languagePath());
        self::assertSame('/modules/xmfblog/language/french', $this->discovery->languagePath('french'));
    }

    public function testAutoloaderPath(): void
    {
        self::assertSame('/modules/xmfblog/autoload.php', $this->discovery->autoloaderPath());
    }

    public function testManifestPath(): void
    {
        self::assertSame('/modules/xmfblog/xoops_version.php', $this->discovery->manifestPath());
    }

    public function testMenuPath(): void
    {
        self::assertSame('/modules/xmfblog/admin/menu.php', $this->discovery->menuPath());
    }

    public function testTestdataPath(): void
    {
        self::assertSame('/modules/xmfblog/testdata/english', $this->discovery->testdataPath());
    }

    public function testAssetsPath(): void
    {
        self::assertSame('/modules/xmfblog/assets', $this->discovery->assetsPath());
    }

    public function testNamingReturnsInstance(): void
    {
        $naming = $this->discovery->naming();
        self::assertInstanceOf(NamingConvention::class, $naming);
        self::assertSame('xmfblog', $naming->dirname);
    }

    public function testCustomNamingConvention(): void
    {
        $naming = new NamingConvention('myblog');
        $discovery = new DiscoveryConvention('/modules/xmfblog', $naming);

        // Uses custom naming for templates
        self::assertSame(
            '/modules/xmfblog/templates/myblog_index.tpl',
            $discovery->templatePath('index'),
        );
    }
}
