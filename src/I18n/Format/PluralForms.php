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

namespace Xmf\I18n\Format;

use Xmf\I18n\Locale\PluralRules;

/**
 * Helpers for the XOOPS 2.8 CLDR category-map plural format and the legacy
 * pipe shorthand. A catalog value may be either:
 *   - a plain string                  'Save'
 *   - a pipe shorthand                'one item|{count} items'
 *   - a CLDR category map             ['one' => '1 item', 'other' => '{count} items']
 *
 * select() returns the raw, unsubstituted form — {@see Interpolator} owns
 * `{count}` (and every other placeholder) substitution.
 *
 * @category  Xmf\I18n\Format\PluralForms
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class PluralForms
{
    /**
     * Expand a 2-form pipe shorthand into a CLDR category map.
     *
     * @return array{one:string,other:string}
     */
    public static function expandPipe(string $value): array
    {
        // 2-form shorthand: use only the first two '|'-separated segments and
        // ignore any remainder (a 3rd+ segment must not fold into 'other').
        $parts = explode('|', $value);

        return [
            'one'   => $parts[0],
            'other' => $parts[1] ?? $parts[0],
        ];
    }

    /**
     * Normalise any plural value into a CLDR category map.
     *
     * @param string|array<string,string> $value
     *
     * @return array<string,string>
     */
    public static function toCategoryMap(string|array $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (str_contains($value, '|')) {
            return self::expandPipe($value);
        }

        return ['other' => $value];
    }

    /**
     * Select the raw form for a count in a locale. Does NOT bind `{count}` —
     * the caller's {@see Interpolator} pass owns all placeholder substitution.
     *
     * @param string|array<string,string> $value
     */
    public static function select(string|array $value, string $locale, int|float $count): string
    {
        $map      = self::toCategoryMap($value);
        $category = PluralRules::category($locale, $count);

        // A custom loader/override may supply a non-string form (e.g. an
        // int); skip/cast rather than let the (string) contract throw.
        foreach ([$map[$category] ?? null, $map['other'] ?? null, reset($map)] as $candidate) {
            if (is_string($candidate)) {
                return $candidate;
            }
            if (is_scalar($candidate)) {
                return (string) $candidate;
            }
        }

        return '';
    }

    /**
     * Is a value a plural form (map or pipe) rather than a plain string?
     *
     * @param string|array<string,string> $value
     */
    public static function isPlural(string|array $value): bool
    {
        return is_array($value) || str_contains($value, '|');
    }
}
