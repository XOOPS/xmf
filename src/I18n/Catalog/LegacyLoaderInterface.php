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
 * Ensures a legacy `language/{folder}/{file}.php` define()-based file has
 * been loaded, so its constants become available to {@see ConstantTier}.
 * Implementations MUST be idempotent per key and MUST NOT throw.
 *
 * @category  Xmf\I18n\Catalog\LegacyLoaderInterface
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
interface LegacyLoaderInterface
{
    public function ensureLoaded(string $dirname, string $legacyFile, string $legacyFolder): bool;
}
