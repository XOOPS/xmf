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

use Xmf\I18n\Translator;

/**
 * Legacy constant lookup tier, delegating to the single existing constant
 * resolver ({@see Translator::t()}) so there is exactly one place that
 * decides which constants are eligible for disclosure via translation.
 *
 * @category  Xmf\I18n\Catalog\ConstantTier
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class ConstantTier
{
    public const KEY_PATTERN = '/^_[A-Z][A-Z0-9_]*\z/';

    /**
     * Whether a key has the form of a legacy language constant: "_", an upper-case letter,
     * then upper-case letters, digits and underscores
     *
     * @param string $key the key to check
     *
     * @return bool true when the key may name a legacy constant
     */
    public static function isEligible(string $key): bool
    {
        return 1 === preg_match(self::KEY_PATTERN, $key);
    }

    /**
     * Resolve a legacy constant, or null when the key is ineligible, undefined or not a string.
     *
     * Decided with defined()/constant(), not by comparing Translator::t()'s result with the
     * key: a constant whose value is its own name, and one whose value is '', are found.
     *
     * @param string $key the constant's name
     *
     * @return string|null the constant's value, or null
     */
    public static function lookup(string $key): ?string
    {
        if (!self::isEligible($key) || !\defined($key)) {
            return null;
        }

        $value = \constant($key);

        return \is_string($value) ? $value : null;
    }
}
