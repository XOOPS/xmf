<?php

declare(strict_types=1);

namespace Xmf\Test\Module;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Xmf\Module\Page;
use Xmf\Module\Submission;
use Xmf\Module\Visitor;

/**
 * Page, Visitor and Submission with a small stand-in for the XOOPS core.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class PageVisitorSubmissionTest extends TestCase
{
    private string $root = '';

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/xmf_page_' . bin2hex(random_bytes(6));
        mkdir($this->root);
        file_put_contents($this->root . '/header.php', '<?php $xoopsTpl = new XmfPageTpl(); $xoTheme = new xos_opal_Theme(); echo "[header ", $xoopsOption["template_main"] ?? "none", "]";');
        file_put_contents($this->root . '/footer.php', '<?php echo "[footer ", json_encode($xoopsTpl->values), "]";');

        define('XOOPS_ROOT_PATH', $this->root);
        define('XOOPS_GROUP_ANONYMOUS', 3);
        require_once __DIR__ . '/fixtures/page_stand_ins.php';
        $GLOBALS['xoopsOption'] = [];
        $GLOBALS['xoopsUser'] = '';
    }

    protected function tearDown(): void
    {
        unlink($this->root . '/header.php');
        unlink($this->root . '/footer.php');
        rmdir($this->root);
    }

    public function testAPageHasHeaderContentAndFooter(): void
    {
        $this->expectOutputString('[header notes.tpl]text[footer {"a":1}]');

        $page = Page::open('notes.tpl');
        echo 'text';
        $page->assign(['a' => 1])->show();
    }

    public function testWithoutATemplateThePagePrintsItsTextItself(): void
    {
        $this->expectOutputString('[header none][footer []]');

        Page::open()->show();
    }

    public function testCurrentKeepsThePageThatIsOpenAlready(): void
    {
        $this->expectOutputString('');
        $GLOBALS['xoopsTpl'] = $template = new \XmfPageTpl();
        Page::current()->assign(['a' => 1]);

        Page::current()->assign(['b' => 2]);
        self::assertSame($template, $GLOBALS['xoopsTpl']);
        self::assertEquals(['a' => 1, 'b' => 2], $template->values);
    }

    public function testTheTitleIsEscaped(): void
    {
        $this->expectOutputString('[header none]');

        Page::open()->title('<b> & "c"');
        self::assertSame('&lt;b&gt; &amp; &quot;c&quot;', $GLOBALS['xoopsTpl']->values['xoops_pagetitle']);
    }

    public function testStylesAndScriptsGoToTheTheme(): void
    {
        $this->expectOutputString('[header none]');

        Page::open()->style('modules/a/a.css')->script('modules/a/a.js');
        self::assertSame([['modules/a/a.css', []], ['modules/a/a.js', ['defer' => 'defer']]], $GLOBALS['xoTheme']->files);
    }

    public function testAGuestIsAVisitorToo(): void
    {
        $guest = Visitor::current();

        self::assertFalse($guest->isMember());
        self::assertSame(0, $guest->id());
        self::assertSame('', $guest->name());
        self::assertSame('', $guest->email());
        self::assertNull($guest->account());
        self::assertSame([XOOPS_GROUP_ANONYMOUS], $guest->groups());
        self::assertFalse($guest->isAdmin());
    }

    public function testAMember(): void
    {
        $GLOBALS['xoopsUser'] = new \XoopsUser(7, 'laura', ['2', '5'], []);
        $laura = Visitor::current();

        self::assertTrue($laura->isMember());
        self::assertSame(7, $laura->id());
        self::assertSame('laura', $laura->name());
        self::assertSame('laura@example.com', $laura->email());
        self::assertSame($GLOBALS['xoopsUser'], $laura->account());
        self::assertSame([2, 5], $laura->groups());
    }

    public function testRightsComeFromTheGroupsAndAdministratorsHaveAll(): void
    {
        $GLOBALS['xoopsModule'] = new \XoopsModule(4);
        \XmfPageRights::$rights = ['notes_read|1|3|4', 'notes_write|9|5|4'];

        self::assertTrue(Visitor::current()->may('notes_read'));
        self::assertFalse(Visitor::current()->may('notes_write', 9));

        $member = new Visitor(new \XoopsUser(7, 'laura', [5], []));
        self::assertTrue($member->may('notes_write', 9));
        self::assertFalse($member->may('notes_write', 8));
        self::assertFalse($member->may('notes_write', 0));
        self::assertFalse($member->isAdmin());

        $admin = new Visitor(new \XoopsUser(1, 'admin', [1], [4]));
        self::assertTrue($admin->isAdmin());
        self::assertTrue($admin->isAdmin(4));
        self::assertTrue($admin->isAdmin('4'));
        self::assertFalse($admin->isAdmin(5));
        self::assertTrue($admin->may('notes_write', 8));
        self::assertFalse($admin->may('notes_write', 0));
    }

    public function testTheRightsOfAnotherModule(): void
    {
        $GLOBALS['xoopsModule'] = new \XoopsModule(4);
        \XmfPageRights::$rights = ['news_read|1|5|9'];
        $member = new Visitor(new \XoopsUser(7, 'laura', [5], []));

        foreach ([9, '9', 'news'] as $news) {
            self::assertTrue($member->may('news_read', 1, $news));
            self::assertFalse($member->may('news_write', 1, $news));
        }
        self::assertFalse($member->may('news_read'));
    }

    public function testAnAdministratorHasNoRightsInAModuleThatIsGone(): void
    {
        $admin = new Visitor(new \XoopsUser(1, 'admin', [1], [4, 99]));

        self::assertFalse($admin->isAdmin(99));
        self::assertFalse($admin->may('notes_read', 1, 99));
    }

    public function testNobodyHasRightsInAModuleThatIsNotInstalled(): void
    {
        $admin = new Visitor(new \XoopsUser(1, 'admin', [1], [4]));

        self::assertFalse($admin->isAdmin('missing'));
        self::assertFalse($admin->may('notes_read', 1, 'missing'));
        self::assertFalse($admin->isAdmin(), 'A page outside of a module');
    }

    public function testOpeningAPageIsNoSubmission(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        self::assertFalse(Submission::received());
    }

    public function testAFormWithAValidToken(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $GLOBALS['xoopsSecurity'] = new \XmfPageSecurity(true);

        self::assertTrue(Submission::received());
    }

    public function testAFormWithoutAValidTokenGoesBack(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $GLOBALS['xoopsSecurity'] = new \XmfPageSecurity(false);

        $this->expectExceptionMessage('edit.php|3|No valid token');
        Submission::received('edit.php');
    }

    public function testTheModuleCanSayItInItsOwnWords(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $GLOBALS['xoopsSecurity'] = new \XmfPageSecurity(false);

        $this->expectExceptionMessage('index.php|3|Please try again');
        Submission::received(message: 'Please try again');
    }

    public function testLeave(): void
    {
        $this->expectExceptionMessage('index.php|2|Saved');
        Page::leave('index.php', 'Saved');
    }
}
