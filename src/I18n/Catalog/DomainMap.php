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
 * The reserved XOOPS 2.8 translation domains and their file basenames /
 * constant prefixes, plus normalisation for the free-text domains a module
 * may ship. A class (not an enum) because non-reserved basenames are valid.
 *
 * @category  Xmf\I18n\Catalog\DomainMap
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class DomainMap
{
    /** @var list<string> */
    public const RESERVED = ['main', 'admin', 'modinfo', 'mail', 'blocks', 'global', 'common', 'user', 'core'];

    /** Normalise a free-text domain selector: trim+lower; invalid syntax falls back to 'main'. */
    public static function normalize(string $domain): string
    {
        $domain = strtolower(trim($domain));
        if (1 !== preg_match('/^[a-z][a-z0-9_]{0,31}\z/', $domain)) {
            return 'main';
        }

        return $domain;
    }

    public static function isReserved(string $domain): bool
    {
        return in_array($domain, self::RESERVED, true);
    }

    /** Catalog file basename for a domain: 'core' maps to 'global'; else identity. */
    public static function legacyFile(string $domain): string
    {
        return 'core' === $domain ? 'global' : $domain;
    }

    /** Conventional XOOPS constant prefix for keys in this domain. */
    public static function constantPrefix(string $domain): string
    {
        return match ($domain) {
            'main'    => '_MD_',
            'admin'   => '_AM_',
            'modinfo' => '_MI_',
            'mail'    => '_MD_',
            'blocks'  => '_MB_',
            'core', 'global' => '_',
            default   => '_',
        };
    }
}
