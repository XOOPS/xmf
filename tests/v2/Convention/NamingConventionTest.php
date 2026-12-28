<?php

declare(strict_types=1);

namespace Xmf\Test\Convention;

use PHPUnit\Framework\TestCase;
use Xmf\Convention\NamingConvention;

final class NamingConventionTest extends TestCase
{
    private NamingConvention $conv;

    protected function setUp(): void
    {
        $this->conv = new NamingConvention('xmfblog');
    }

    public function testDirnameIsLowercased(): void
    {
        $conv = new NamingConvention('XmfBlog');
        self::assertSame('xmfblog', $conv->dirname);
    }

    public function testNamespaceIsUcfirst(): void
    {
        self::assertSame('Xmfblog', $this->conv->namespace);
    }

    public function testUpperDirname(): void
    {
        self::assertSame('XMFBLOG', $this->conv->upperDirname);
    }

    public function testTableName(): void
    {
        self::assertSame('xmfblog_posts', $this->conv->tableName('posts'));
        self::assertSame('xmfblog_categories', $this->conv->tableName('categories'));
    }

    public function testEntityClass(): void
    {
        self::assertSame('Xmfblog\Post', $this->conv->entityClass('Post'));
        self::assertSame('Xmfblog\Category', $this->conv->entityClass('Category'));
    }

    public function testHandlerClass(): void
    {
        self::assertSame('Xmfblog\PostHandler', $this->conv->handlerClass('Post'));
    }

    public function testTemplateName(): void
    {
        self::assertSame('xmfblog_index.tpl', $this->conv->templateName('index'));
        self::assertSame('xmfblog_view.tpl', $this->conv->templateName('view'));
    }

    public function testTemplateNameWithPrefix(): void
    {
        self::assertSame('xmfblog_admin_posts.tpl', $this->conv->templateName('posts', 'admin'));
    }

    public function testLangConstant(): void
    {
        self::assertSame('_MI_XMFBLOG_NAME', $this->conv->langConstant('NAME'));
        self::assertSame('_MI_XMFBLOG_DESC', $this->conv->langConstant('DESC'));
    }

    public function testLangConstantWithScope(): void
    {
        self::assertSame('_AM_XMFBLOG_POST_SAVED', $this->conv->langConstant('POST_SAVED', 'AM'));
        self::assertSame('_CO_XMFBLOG_BADMIN', $this->conv->langConstant('BADMIN', 'CO'));
        self::assertSame('_MB_XMFBLOG_RECENT', $this->conv->langConstant('RECENT', 'MB'));
    }

    public function testAdminLink(): void
    {
        self::assertSame('admin/index.php', $this->conv->adminLink('index.php'));
        self::assertSame('admin/post.php', $this->conv->adminLink('post.php'));
    }

    public function testBlockFunction(): void
    {
        self::assertSame('xmfblog_block_recent', $this->conv->blockFunction('recent'));
    }

    public function testPermissionName(): void
    {
        self::assertSame('xmfblog_read', $this->conv->permissionName('read'));
        self::assertSame('xmfblog_submit', $this->conv->permissionName('submit'));
    }
}
