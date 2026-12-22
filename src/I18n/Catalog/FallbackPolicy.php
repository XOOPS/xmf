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

use Xmf\I18n\Locale\LocaleTag;

/**
 * The per-lookup locale fallback chain: target locale, its base language,
 * the pack-declared fallback (if any), then a configurable floor locale.
 * Fixes the previous hard-coded ['en-US', 'en'] chain with an injectable
 * floor.
 *
 * @category  Xmf\I18n\Catalog\FallbackPolicy
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class FallbackPolicy
{
    public function __construct(public string $floorLocale = 'en_US')
    {
    }

    /**
     * @return list<string> [$locale, base language, $packFallback, floor], each
     *                       LocaleTag-normalized, empties dropped, de-duped
     *                       preserving order. Never empty.
     */
    public function chain(string $locale, ?string $packFallback = null): array
    {
        $tag = LocaleTag::of($locale);

        $candidates = [
            $locale,
            null !== $tag ? $tag->baseLanguage() : '',
            $packFallback ?? '',
            $this->floorLocale,
        ];

        $out = [];
        foreach ($candidates as $candidate) {
            $normalized = LocaleTag::normalize((string) $candidate);
            if (null === $normalized || '' === $normalized) {
                continue;
            }
            if (!in_array($normalized, $out, true)) {
                $out[] = $normalized;
            }
        }

        if ([] === $out) {
            $floor = LocaleTag::normalize($this->floorLocale);
            $out[] = $floor ?? $this->floorLocale;
        }

        return $out;
    }
}
