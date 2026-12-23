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
 * Cache for parsed catalogs, keyed by an opaque string built by the caller.
 * P2 supplies a stamped file-backed implementation; the engine only needs
 * this seam plus the in-memory {@see RequestCache}.
 *
 * @category  Xmf\I18n\Catalog\CatalogCacheInterface
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
interface CatalogCacheInterface
{
    /** @return array<string,string|array<string,string>>|null null on miss */
    public function get(string $key): ?array;

    /** @param array<string,string|array<string,string>> $catalog */
    public function set(string $key, array $catalog): void;

    public function has(string $key): bool;

    public function clear(): void;
}
