<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

declare(strict_types=1);

namespace Xmf\Permissions;

/**
 * A permission read that failed, as opposed to one that found no grants.
 *
 * Thrown by a GroupPermissionGateway when the store could not be read; the synchronizer
 * then writes nothing, because "no groups" would make it delete grants it never saw.
 *
 * @category  Xmf\Permissions\PermissionReadException
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class PermissionReadException extends \RuntimeException
{
}
