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
 * In-memory, per-request catalog cache. No persistence, no TTL — just
 * avoids re-parsing the same (dirname, domain, locale) catalog twice within
 * one request/process.
 *
 * @category  Xmf\I18n\Catalog\RequestCache
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class RequestCache implements CatalogCacheInterface
{
    /** @var array<string,array<string,string|array<string,string>>> */
    private array $items = [];

    public function get(string $key): ?array
    {
        return $this->items[$key] ?? null;
    }

    public function set(string $key, array $catalog): void
    {
        $this->items[$key] = $catalog;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->items);
    }

    public function clear(): void
    {
        $this->items = [];
    }
}
