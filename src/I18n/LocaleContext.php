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

namespace Xmf\I18n;

use Xmf\I18n\Locale\LegacyCodes;
use Xmf\I18n\Locale\LocaleTag;

/**
 * The active locale for a resolution/translation call: canonical tag,
 * legacy language folder (for the legacy constant tier), and an optional
 * pack-declared fallback tag.
 *
 * @category  Xmf\I18n\LocaleContext
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class LocaleContext
{
    public function __construct(
        public string $tag,
        public string $legacyFolder,
        public ?string $fallbackTag = null,
    ) {
    }

    /**
     * Derive a context from any accepted tag input; never throws. An invalid
     * tag falls back to the floor (en_US/english); $legacyFolder, when
     * omitted, is derived via {@see LegacyCodes}, defaulting to 'english'.
     */
    public static function of(string $tag, ?string $legacyFolder = null): self
    {
        $normalized = LocaleTag::normalize($tag) ?? 'en_US';

        if (null === $legacyFolder) {
            $legacyFolder = LegacyCodes::toLegacy($normalized) ?? 'english';
        }

        return new self($normalized, $legacyFolder);
    }

    /** The floor context: en_US / english. */
    public static function floor(): self
    {
        return new self('en_US', 'english');
    }

    public function baseLanguage(): string
    {
        return explode('_', $this->tag)[0];
    }

    public function bcp47(): string
    {
        return str_replace('_', '-', $this->tag);
    }

    /** Scoped clone with a new tag; re-derives the legacy folder, keeps fallbackTag. */
    public function withTag(string $tag): self
    {
        $normalized   = LocaleTag::normalize($tag) ?? $this->tag;
        $legacyFolder = LegacyCodes::toLegacy($normalized) ?? $this->legacyFolder;

        return new self($normalized, $legacyFolder, $this->fallbackTag);
    }
}
