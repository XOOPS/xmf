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
 * An override provider that is bound to one locale and can give the provider
 * of another one, for a translation into a language other than the active one.
 *
 * @category  Xmf\I18n\Catalog\ScopedOverrideProviderInterface
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
interface ScopedOverrideProviderInterface extends OverrideProviderInterface
{
    /**
     * @param string $locale canonical locale tag
     *
     * @return OverrideProviderInterface the provider of that locale
     */
    public function withLocale(string $locale): OverrideProviderInterface;
}
