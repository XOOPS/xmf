<?php

declare(strict_types=1);

namespace Xmf\Test\Blueprint;

use PHPUnit\Framework\TestCase;
use Xmf\Blueprint\AdminGenerator;
use Xmf\Blueprint\BlueprintDefinition;
use Xmf\Blueprint\TemplateEngine;
use Xmf\Convention\NamingConvention;

final class AdminGeneratorTest extends TestCase
{
    private AdminGenerator $generator;

    private NamingConvention $naming;

    protected function setUp(): void
    {
        $this->generator = new AdminGenerator(new TemplateEngine());
        $this->naming = new NamingConvention('xmfblog');
    }

    private function makeDefinition(): BlueprintDefinition
    {
        $def = new BlueprintDefinition('xmfblog');
        $def->addEntity('post', [
            ['name' => 'post_id', 'type' => 'INT'],
            ['name' => 'title', 'type' => 'TXTBOX', 'maxlength' => 255, 'required' => true],
            ['name' => 'body', 'type' => 'TXTAREA', 'required' => true],
            ['name' => 'status', 'type' => 'INT', 'default' => 0],
        ]);

        return $def;
    }

    public function testGenerateAdminPageStructure(): void
    {
        $def = $this->makeDefinition();
        $code = $this->generator->generateAdminPage($def, 'post', $this->naming);

        self::assertStringContainsString('declare(strict_types=1)', $code);
        self::assertStringContainsString('xoops_cp_header()', $code);
        self::assertStringContainsString('xoops_cp_footer()', $code);
        self::assertStringContainsString("displayNavigation('post.php')", $code);
        self::assertStringContainsString("Request::getString('op', 'list')", $code);
        self::assertStringContainsString("case 'list':", $code);
        self::assertStringContainsString("case 'edit':", $code);
        self::assertStringContainsString("case 'save':", $code);
        self::assertStringContainsString("case 'delete':", $code);
    }

    public function testGenerateAdminPageUsesHandler(): void
    {
        $def = $this->makeDefinition();
        $code = $this->generator->generateAdminPage($def, 'post', $this->naming);

        self::assertStringContainsString('\Xmfblog\PostHandler', $code);
        self::assertStringContainsString('$handler->getObjects()', $code);
        self::assertStringContainsString('$handler->insert($entity)', $code);
        self::assertStringContainsString('$handler->delete($entity)', $code);
    }

    public function testGenerateAdminPageSaveBindsFields(): void
    {
        $def = $this->makeDefinition();
        $code = $this->generator->generateAdminPage($def, 'post', $this->naming);

        self::assertStringContainsString("setVar('title'", $code);
        self::assertStringContainsString("Request::getString('title'", $code);
        self::assertStringContainsString("setVar('status'", $code);
        self::assertStringContainsString("Request::getInt('status'", $code);
    }

    public function testGenerateAdminPageRedirects(): void
    {
        $def = $this->makeDefinition();
        $code = $this->generator->generateAdminPage($def, 'post', $this->naming);

        self::assertStringContainsString("redirect_header('post.php'", $code);
        self::assertStringContainsString('_AM_XMFBLOG_POST_SAVED', $code);
        self::assertStringContainsString('_AM_XMFBLOG_POST_DELETED', $code);
    }

    public function testGenerateListTemplate(): void
    {
        $def = $this->makeDefinition();
        $tpl = $this->generator->generateListTemplate($def, 'post', $this->naming);

        // Has header for title (TXTBOX), not body (TXTAREA)
        self::assertStringContainsString('<th>Title</th>', $tpl);
        self::assertStringNotContainsString('<th>Body</th>', $tpl); // textarea skipped
        self::assertStringContainsString('<th>Status</th>', $tpl);
        self::assertStringContainsString('<th>Actions</th>', $tpl);

        // Data columns
        self::assertStringContainsString('$item.title', $tpl);
        self::assertStringContainsString('$item.status', $tpl);

        // Action links
        self::assertStringContainsString('op=edit', $tpl);
        self::assertStringContainsString('op=delete', $tpl);
        self::assertStringContainsString('post_id', $tpl);
    }

    public function testGenerateListTemplateAddButton(): void
    {
        $def = $this->makeDefinition();
        $tpl = $this->generator->generateListTemplate($def, 'post', $this->naming);

        self::assertStringContainsString('_AM_XMFBLOG_POST_ADD', $tpl);
        self::assertStringContainsString('xmf-btn--primary', $tpl);
    }

    public function testGenerateMenuEntry(): void
    {
        $def = $this->makeDefinition();
        $menu = $this->generator->generateMenuEntry($def, 'post');

        self::assertStringContainsString('_MI_XMFBLOG_ADMIN_POSTS', $menu);
        self::assertStringContainsString("'admin/post.php'", $menu);
        self::assertStringContainsString('content.png', $menu);
    }

    public function testGenerateLanguageConstants(): void
    {
        $def = $this->makeDefinition();
        $lang = $this->generator->generateLanguageConstants($def, 'post');

        self::assertStringContainsString("_AM_XMFBLOG_POST_LIST", $lang);
        self::assertStringContainsString("_AM_XMFBLOG_POST_ADD", $lang);
        self::assertStringContainsString("_AM_XMFBLOG_POST_EDIT", $lang);
        self::assertStringContainsString("_AM_XMFBLOG_POST_DELETE", $lang);
        self::assertStringContainsString("_AM_XMFBLOG_POST_SAVED", $lang);
        self::assertStringContainsString("_AM_XMFBLOG_POST_DELETED", $lang);
        self::assertStringContainsString("_AM_XMFBLOG_POST_CONFIRM_DELETE", $lang);
        self::assertStringContainsString("_AM_XMFBLOG_POST_POST_ID", $lang);
        self::assertStringContainsString("_AM_XMFBLOG_POST_TITLE", $lang);
        self::assertStringContainsString("_AM_XMFBLOG_POST_BODY", $lang);
    }
}
