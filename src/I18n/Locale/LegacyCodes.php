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
 * Bidirectional mapping between legacy XOOPS language folder names ("english",
 * "schinese") and canonical POSIX-underscore locale tags ("en_US", "zh_CN").
 *
 * This is the migration seam that lets the 2.8 engine read legacy
 * /language/{folder}/ trees while resolving keys against modern
 * /locale/{tag}/ catalogs.
 *
 * @category  Xmf\I18n\Locale\LegacyCodes
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class LegacyCodes
{
    /**
     * legacy folder name => canonical POSIX-underscore locale tag
     *
     * When several folders share a tag, the one that XOOPS ships comes first.
     */
    private const MAP = [
        'arabic'        => 'ar',
        'bosnian'       => 'bs',
        'bulgarian'     => 'bg',
        'catalan'       => 'ca',
        'croatian'      => 'hr',
        'czech'         => 'cs',
        'danish'        => 'da',
        'dutch'         => 'nl',
        'english'       => 'en_US',
        'estonian'      => 'et',
        'finnish'       => 'fi',
        'french'        => 'fr',
        'galician'      => 'gl',
        'german'        => 'de',
        'greek'         => 'el',
        'gujarati'      => 'gu',
        'hebrew'        => 'he',
        'hindi'         => 'hi',
        'hungarian'     => 'hu',
        'indonesian'    => 'id',
        'italian'       => 'it',
        'japanese'      => 'ja',
        'korean'        => 'ko',
        'latvian'       => 'lv',
        'lithuanian'    => 'lt',
        'malaysian'     => 'ms',
        'maltese'       => 'mt',
        'norwegian'     => 'nb',
        'persian'       => 'fa',
        'polish'        => 'pl',
        'brazilian'     => 'pt_BR',
        'portuguesebr'  => 'pt_BR',
        'portuguese'    => 'pt',
        'romanian'      => 'ro',
        'russian'       => 'ru',
        'serbian'       => 'sr',
        'schinese'      => 'zh_CN',
        'schinese_utf8' => 'zh_CN',
        'tchinese'      => 'zh_TW',
        'tchinese_utf8' => 'zh_TW',
        'slovak'        => 'sk',
        'slovenian'     => 'sl',
        'spanish'       => 'es',
        'swedish'       => 'sv',
        'thai'          => 'th',
        'turkish'       => 'tr',
        'ukrainian'     => 'uk',
        'urdu'          => 'ur',
        'vietnamese'    => 'vi',
        'albanian'      => 'sq',
        'filipino'      => 'fil',
    ];

    /** @return string|null canonical locale tag, or null if not a known legacy folder name */
    public static function toTag(string $folder): ?string
    {
        return self::MAP[strtolower(trim($folder))] ?? null;
    }

    /**
     * @return string|null first legacy folder name for a locale tag, or null.
     *                      Matches on exact tag, then on the plain language, then on base language.
     */
    public static function toLegacy(string $tag): ?string
    {
        $tag = trim($tag);
        $base = explode('_', $tag)[0];
        foreach ([$tag, $base] as $wanted) {
            $folder = array_search($wanted, self::MAP, true);
            if (false !== $folder) {
                return $folder;
            }
        }
        foreach (self::MAP as $folder => $code) {
            if (explode('_', $code)[0] === $base) {
                return $folder;
            }
        }

        return null;
    }

    /** @return array<string,string> the full legacy=>tag map */
    public static function all(): array
    {
        return self::MAP;
    }

    /**
     * Build a synthetic identifier for an unknown legacy folder name, so a
     * load can never fail just because the folder isn't in the map.
     */
    public static function syntheticTag(string $folder): string
    {
        $slug = strtolower(trim($folder));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        if ('' === $slug) {
            $slug = 'unknown';
        }

        // i18n schema columns are varchar(35). Preserve readable short tags,
        // while keeping long/near-identical folder names deterministic and
        // collision-resistant instead of relying on database truncation.
        if (strlen($slug) > 32) {
            $slug = substr($slug, 0, 23) . '-' . substr(hash('sha256', $slug), 0, 8);
        }

        return 'x-' . $slug;
    }
}
