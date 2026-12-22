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

namespace Xmf\I18n\Loader;

/**
 * Loads a single (dirname, domain, locale) catalog. Implementations MUST NOT
 * throw — any load failure (missing file, invalid path components, invalid
 * shape) resolves to a null/empty result, never an exception.
 *
 * @category  Xmf\I18n\Loader\CatalogLoaderInterface
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
interface CatalogLoaderInterface
{
    /**
     * @return array<string,string|array<string,string>>|null null = no catalog for this triple
     */
    public function load(string $dirname, string $domain, string $locale): ?array;

    public function has(string $dirname, string $domain, string $locale): bool;

    /**
     * @return list<string> absolute paths consulted — the P2 cache-stamp seam
     */
    public function sources(string $dirname, string $domain, string $locale): array;
}
