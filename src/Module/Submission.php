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

use Xmf\Request;

/**
 * A form that the visitor has sent.
 *
 *     if (Submission::received()) {
 *         // The form is from this site, and it is still valid.
 *     }
 *
 * The form needs the token of XOOPS: <{securityToken}> in a template, or a form object with a token.
 *
 * @category  Xmf\Module\Submission
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class Submission
{
    /**
     * Did the visitor send a form? Without a valid token, the visitor goes back with a message.
     *
     * @param string $back    page with the form
     * @param string $message empty for the message of XOOPS
     *
     * @return bool false when nobody sent a form, true for a form with a valid token. Otherwise the script ends here.
     */
    public static function received(string $back = 'index.php', string $message = ''): bool
    {
        if (Request::getMethod() !== 'POST') {
            return false;
        }

        /** @var \XoopsSecurity $security */
        $security = $GLOBALS['xoopsSecurity'];
        if (!$security->check()) {
            /** @var list<string> $errors */
            $errors = $security->getErrors();
            Page::leave($back, $message !== '' ? $message : implode('<br>', $errors), 3);
        }

        return true;
    }
}
