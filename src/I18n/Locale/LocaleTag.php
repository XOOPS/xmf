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

use Xmf\I18n\Security\PathException;

/**
 * A canonical POSIX-underscore locale tag (e.g. "pt_BR", ADR-004).
 *
 * @category  Xmf\I18n\Locale\LocaleTag
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class LocaleTag
{
    public function __construct(public string $canonical)
    {
    }

    /**
     * Normalise a tag: accept legacy folder names ("english"), BCP-47
     * ("pt-BR"), or already-canonical underscore tags ("pt_BR"); return the
     * canonical underscore form, or null if not a valid locale identifier.
     *
     * Legacy folder names are tried FIRST so a folder name is always
     * resolved via the authoritative {@see LegacyCodes} table rather than
     * being (mis)parsed as a language subtag.
     */
    public static function normalize(string $tag): ?string
    {
        $tag = trim($tag);
        if ('' === $tag) {
            return null;
        }

        $legacy = LegacyCodes::toTag($tag);
        if (null !== $legacy) {
            return $legacy;
        }

        $tag   = str_replace('-', '_', $tag);
        $parts = explode('_', $tag);

        $lang = strtolower($parts[0]);
        if (1 !== preg_match('/^[a-z]{2,3}\z/', $lang)) {
            return null;
        }
        $out = [$lang];

        foreach (array_slice($parts, 1) as $sub) {
            if ('' === $sub) {
                return null;
            }
            if (1 === preg_match('/^[a-z]{4}\z/i', $sub)) {          // script: Title-case
                $out[] = ucfirst(strtolower($sub));
            } elseif (1 === preg_match('/^[a-z]{2}\z/i', $sub)) {    // region: UPPER
                $out[] = strtoupper($sub);
            } elseif (1 === preg_match('/^[0-9]{3}\z/', $sub)) {     // numeric region
                $out[] = $sub;
            } elseif (1 === preg_match('/^[a-z0-9]{2,8}\z/i', $sub)) { // variant
                $out[] = strtolower($sub);
            } else {
                return null;
            }
        }

        return implode('_', $out);
    }

    /** Build a {@see LocaleTag} from any accepted input, or null if invalid. */
    public static function of(string $tag): ?self
    {
        $normalized = self::normalize($tag);

        return null === $normalized ? null : new self($normalized);
    }

    /** Is $tag already in exact canonical underscore form? */
    public static function isCanonical(string $tag): bool
    {
        return self::normalize($tag) === $tag;
    }

    /**
     * Assert $tag is already canonical and return it unchanged.
     *
     * @throws PathException when $tag is not exactly canonical (including
     *                        non-canonical casing such as "EN_us"/"en_us")
     */
    public static function assertCanonical(string $tag): string
    {
        if (!self::isCanonical($tag)) {
            throw new PathException("Invalid or non-canonical locale tag: {$tag}");
        }

        return $tag;
    }

    /** BCP-47 form (hyphen-joined), e.g. "pt-BR". */
    public function bcp47(): string
    {
        return str_replace('_', '-', $this->canonical);
    }

    /** Base language subtag, e.g. "pt" for "pt_BR". */
    public function baseLanguage(): string
    {
        return explode('_', $this->canonical)[0];
    }

    /** Legacy XOOPS language folder name for this tag, or null if none maps. */
    public function legacyFolder(): ?string
    {
        return LegacyCodes::toLegacy($this->canonical);
    }

    public function __toString(): string
    {
        return $this->canonical;
    }
}
