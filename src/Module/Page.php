<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Module;

/**
 * A page of a module, between the header and the footer of the site.
 *
 *     $page = Page::open('toolshed_index.tpl');
 *     $page->assign(['tools' => $tools]);
 *     $page->show();
 *
 * It does the same as header.php, $xoopsTpl and footer.php, which still work.
 * The idea is from XOOPS 2.6: $xoops->header() and $xoops->footer().
 *
 * @category  Xmf\Module\Page
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class Page
{
    private const ENCODING = 'UTF-8';

    private function __construct()
    {
    }

    /**
     * Start the page. What the script prints from now on appears inside the theme.
     *
     * @param string $template of this module, or empty for a page that prints its text itself
     */
    public static function open(string $template = ''): self
    {
        // The files of the core expect to run outside of a function, so they get the variables that they share.
        global $xoopsOption, $xoopsConfig, $xoopsModule, $xoopsUser, $xoopsTpl, $xoTheme, $xoopsTheme;
        global $xoopsThemeFactory, $xoopsLogger, $xoopsPreload;

        /** @var array<string, mixed> $xoopsOption */
        if ($template !== '') {
            $xoopsOption['template_main'] = $template;
        }
        // @phpstan-ignore requireOnce.fileNotFound (the file is part of the core)
        require_once XOOPS_ROOT_PATH . '/header.php';

        return new self();
    }

    /**
     * The page that something else has opened already, for example the administration of XOOPS.
     *
     * @return self to give values to its template
     */
    public static function current(): self
    {
        return new self();
    }

    /** The title in the browser, as plain text. */
    public function title(string $title): self
    {
        return $this->assign(['xoops_pagetitle' => htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, self::ENCODING)]);
    }

    /** @param array<string, mixed> $values for the template, by name */
    public function assign(array $values): self
    {
        /** @var \XoopsTpl $template */
        $template = $GLOBALS['xoopsTpl'];
        $template->assign($values);

        return $this;
    }

    /** @param string $file in the folder of the site, such as 'modules/toolshed/assets/css/style.css' */
    public function style(string $file): self
    {
        self::theme()->addStylesheet($file);

        return $this;
    }

    /** @param string $file in the folder of the site. It runs when the page is complete. */
    public function script(string $file): self
    {
        self::theme()->addScript($file, ['defer' => 'defer']);

        return $this;
    }

    /** Send the page. */
    public function show(): void
    {
        global $xoopsOption, $xoopsConfig, $xoopsModule, $xoopsUser, $xoopsTpl, $xoTheme, $xoopsTheme;
        global $xoopsLogger, $xoopsPreload;

        // @phpstan-ignore requireOnce.fileNotFound (the file is part of the core)
        require_once XOOPS_ROOT_PATH . '/footer.php';
    }

    /**
     * Go to another page of this site, with a message. The script ends here.
     *
     * @param string $url     such as 'index.php'
     * @param string $message for the visitor
     * @param int    $seconds that the message stays
     */
    public static function leave(string $url, string $message = '', int $seconds = 2): never
    {
        redirect_header($url, $seconds, $message);
        exit;
    }

    private static function theme(): \xos_opal_Theme
    {
        /** @var \xos_opal_Theme $theme */
        $theme = $GLOBALS['xoTheme'];

        return $theme;
    }
}
