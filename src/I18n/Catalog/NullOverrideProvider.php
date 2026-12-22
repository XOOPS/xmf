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
 * Null-object override provider: never carries an override. Deliberately
 * NOT a port of the donor SiteOverrideStore (which wrote executable PHP) —
 * P3 supplies a real, storage-backed implementation.
 *
 * @category  Xmf\I18n\Catalog\NullOverrideProvider
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class NullOverrideProvider implements OverrideProviderInterface
{
    public function lookup(string $dirname, string $domain, string $key, string $locale): string|array|null
    {
        return null;
    }

    public function isEmpty(): bool
    {
        return true;
    }
}
