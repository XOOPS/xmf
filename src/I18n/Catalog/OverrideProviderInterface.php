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
 * Site-level translation override lookup — tier 1 of the resolution chain.
 * P3 supplies a database-backed implementation.
 *
 * @category  Xmf\I18n\Catalog\OverrideProviderInterface
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
interface OverrideProviderInterface
{
    public function lookup(string $dirname, string $domain, string $key, string $locale): string|array|null;

    /** True when this provider carries no overrides at all — resolver skips the tier entirely. */
    public function isEmpty(): bool;
}
