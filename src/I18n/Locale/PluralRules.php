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

namespace Xmf\I18n\Locale;

/**
 * CLDR plural-category resolver (zero/one/two/few/many/other).
 *
 * Prefers Punic (full CLDR coverage) when available; falls back to a
 * compact, self-contained table covering the locale families XOOPS ships, so
 * the engine still resolves correctly without the dependency. Never throws.
 *
 * @category  Xmf\I18n\Locale\PluralRules
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class PluralRules
{
    /** Locales with a single form (no count distinction). */
    private const NO_PLURAL = ['ja', 'zh', 'ko', 'vi', 'th', 'id', 'ms', 'fa', 'tr', 'lo', 'km', 'my'];

    /**
     * Resolve the CLDR plural category for a count in a locale. Never throws.
     *
     * @return string one of zero|one|two|few|many|other
     */
    public static function category(string $locale, int|float $count): string
    {
        if (self::usingPunic()) {
            try {
                /** @var string $rule */
                $rule = \Punic\Plural::getRuleOfType($count, \Punic\Plural::RULETYPE_CARDINAL, $locale);

                return $rule;
            } catch (\Throwable) {
                // fall through to the built-in table
            }
        }

        return self::fallbackCategory($locale, $count);
    }

    /**
     * The donor-table fallback used when Punic is unavailable (or throws).
     * Kept as its own method so it can be exercised directly (bypassing the
     * Punic-primary branch) by tests that need to prove its behaviour in
     * isolation, e.g. the CLDR fraction-operand guard below.
     */
    private static function fallbackCategory(string $locale, int|float $count): string
    {
        $lang = self::baseLanguage($locale);

        // The donor table is built entirely from integer modular arithmetic
        // and has no notion of the CLDR fraction ("v"/"f") operand, so a
        // non-integer count (e.g. 1.5) must not be truncated into looking
        // like an integer count — that would wrongly select 'one' for values
        // no CLDR "one" rule actually covers. Punic (the primary resolver
        // above) already handles fractions correctly; this fallback only
        // ever runs without it.
        if (is_float($count) && $count !== floor($count)) {
            // Czech and Slovak use "many" for fractions only.
            return in_array($lang, ['cs', 'sk'], true) ? 'many' : 'other';
        }

        $i = (int) abs($count);

        if (in_array($lang, self::NO_PLURAL, true)) {
            return 'other';
        }

        return match ($lang) {
            'fr', 'pt', 'hi' => (0 === $i || 1 === $i) ? 'one' : 'other',
            'ru', 'uk', 'sr', 'hr', 'bs' => self::eastSlavic($i),
            'pl'             => self::polish($i),
            'cs', 'sk'       => self::czech($i),
            'lt'             => self::lithuanian($i),
            'lv'             => self::latvian($i),
            'ro'             => self::romanian($i),
            'ar'             => self::arabic($i),
            default          => 1 === $i ? 'one' : 'other', // Germanic/Romance one/other
        };
    }

    /**
     * The ordered list of categories a locale actually uses.
     *
     * @return list<string>
     */
    public static function categoriesFor(string $locale): array
    {
        $lang = self::baseLanguage($locale);
        if (in_array($lang, self::NO_PLURAL, true)) {
            return ['other'];
        }

        return match ($lang) {
            'fr', 'pt', 'hi'             => ['one', 'other'],
            'ru', 'uk', 'sr', 'hr', 'bs' => ['one', 'few', 'many', 'other'],
            'pl'                         => ['one', 'few', 'many', 'other'],
            'cs', 'sk'                   => ['one', 'few', 'many', 'other'],
            'lt'                         => ['one', 'few', 'other'],
            'lv'                         => ['zero', 'one', 'other'],
            'ro'                         => ['one', 'few', 'other'],
            'ar'                         => ['zero', 'one', 'two', 'few', 'many', 'other'],
            default                      => ['one', 'other'],
        };
    }

    /** Whether Punic is available for CLDR-accurate plural resolution. */
    public static function usingPunic(): bool
    {
        return class_exists(\Punic\Plural::class);
    }

    /** Best-effort base-language extraction; never throws, '' on failure. */
    private static function baseLanguage(string $locale): string
    {
        $normalized = LocaleTag::normalize($locale);
        if (null !== $normalized) {
            return explode('_', $normalized)[0];
        }

        $lang = strtolower(explode('_', str_replace('-', '_', $locale))[0]);

        return (1 === preg_match('/^[a-z]{2,3}$/', $lang)) ? $lang : '';
    }

    private static function eastSlavic(int $i): string
    {
        $mod10  = $i % 10;
        $mod100 = $i % 100;
        if (1 === $mod10 && 11 !== $mod100) {
            return 'one';
        }
        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return 'few';
        }

        return 'many';
    }

    private static function polish(int $i): string
    {
        if (1 === $i) {
            return 'one';
        }
        $mod10  = $i % 10;
        $mod100 = $i % 100;
        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return 'few';
        }

        return 'many';
    }

    private static function czech(int $i): string
    {
        if (1 === $i) {
            return 'one';
        }
        if ($i >= 2 && $i <= 4) {
            return 'few';
        }

        return 'other';
    }

    private static function lithuanian(int $i): string
    {
        $mod10  = $i % 10;
        $mod100 = $i % 100;
        if (1 === $mod10 && ($mod100 < 11 || $mod100 > 19)) {
            return 'one';
        }
        // $mod10 is 0-9 (called with abs value), so ">= 2" already implies "<= 9".
        if ($mod10 >= 2 && ($mod100 < 11 || $mod100 > 19)) {
            return 'few';
        }

        return 'other';
    }

    private static function latvian(int $i): string
    {
        if (0 === $i % 10 || ($i % 100 >= 11 && $i % 100 <= 19)) {
            return 'zero';
        }
        // The zero branch already returned for $i % 100 in 11-19, so "!= 11" holds here.
        if (1 === $i % 10) {
            return 'one';
        }

        return 'other';
    }

    private static function romanian(int $i): string
    {
        if (1 === $i) {
            return 'one';
        }
        if (0 === $i || ($i % 100 >= 1 && $i % 100 <= 19)) {
            return 'few';
        }

        return 'other';
    }

    private static function arabic(int $i): string
    {
        return match (true) {
            0 === $i                        => 'zero',
            1 === $i                         => 'one',
            2 === $i                         => 'two',
            $i % 100 >= 3 && $i % 100 <= 10  => 'few',
            $i % 100 >= 11                   => 'many',
            default                          => 'other',
        };
    }
}
