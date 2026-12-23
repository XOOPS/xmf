<?php

declare(strict_types=1);

namespace Xmf\I18n;

/**
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

/** Opt-in test failure for transFor(); the total static translate() facade still never throws. */
final class MissingTranslationException extends \RuntimeException
{
}
