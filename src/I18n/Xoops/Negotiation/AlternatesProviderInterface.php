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

namespace Xmf\I18n\Xoops\Negotiation;

use Xmf\I18n\LocaleContext;

/**
 * Seam for a future `hreflang`/alternate-URL provider (interface only in
 * P2 — no implementation ships until a later phase).
 *
 * @category  Xmf\I18n\Xoops\Negotiation\AlternatesProviderInterface
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
interface AlternatesProviderInterface
{
    /** @return array<string,string> BCP-47 tag => absolute URL */
    public function alternates(RequestContext $request, LocaleContext $current): array;
}
