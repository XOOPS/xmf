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

namespace Xmf\I18n\Catalog;

/**
 * Which tier of the 11-tier fallback chain satisfied a lookup. Powers
 * resolution-source tracking (the "where did this string come from?"
 * debug/health feature).
 *
 * @category  Xmf\I18n\Catalog\ResolutionSource
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
enum ResolutionSource: string
{
    case Override       = 'override';
    case LocaleCatalog   = 'locale_catalog';
    case LocaleFallback  = 'locale_fallback';
    case CoreDomain      = 'core_domain';
    case CoreGlobal      = 'core_global';
    case LegacyConstant  = 'legacy_constant';
    case Missing         = 'missing';

    /** Did the lookup resolve to a value? */
    public function found(): bool
    {
        return self::Missing !== $this;
    }
}
