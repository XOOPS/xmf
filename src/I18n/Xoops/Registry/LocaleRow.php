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

namespace Xmf\I18n\Xoops\Registry;

/**
 * Immutable row shape for one `i18n_locales` record.
 *
 * @category  Xmf\I18n\Xoops\Registry\LocaleRow
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class LocaleRow
{
    public function __construct(
        public int $localeId,
        public string $tag,
        public string $legacyFolder,
        public string $nativeName,
        public string $englishName,
        public string $direction,
        public string $charset,
        public string $fallbackTag,
        public bool $isEnabled,
        public bool $isDefault,
        public int $weight,
        public string $flagImage,
        public string $packVersion,
        public int $coverage,
    ) {
    }

    /**
     * Build from a raw DB/cache row. Tolerant of mysqli's all-string fetchArray()
     * shape and of a plain cached array — every field is coerced explicitly and a
     * missing key falls back to a safe default rather than a notice.
     *
     * @param array<string,mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            (int) ($row['locale_id'] ?? $row['localeId'] ?? 0),
            (string) ($row['tag'] ?? ''),
            (string) ($row['legacy_folder'] ?? $row['legacyFolder'] ?? ''),
            (string) ($row['native_name'] ?? $row['nativeName'] ?? ''),
            (string) ($row['english_name'] ?? $row['englishName'] ?? ''),
            (string) ($row['direction'] ?? 'ltr'),
            (string) ($row['charset'] ?? 'UTF-8'),
            (string) ($row['fallback_tag'] ?? $row['fallbackTag'] ?? ''),
            (bool) ($row['is_enabled'] ?? $row['isEnabled'] ?? false),
            (bool) ($row['is_default'] ?? $row['isDefault'] ?? false),
            (int) ($row['weight'] ?? 0),
            (string) ($row['flag_image'] ?? $row['flagImage'] ?? ''),
            (string) ($row['pack_version'] ?? $row['packVersion'] ?? ''),
            (int) ($row['coverage'] ?? 0),
        );
    }

    /** @return array<string, int|string|bool> Stable cache representation. */
    public function toArray(): array
    {
        return [
            'locale_id'     => $this->localeId,
            'tag'           => $this->tag,
            'legacy_folder' => $this->legacyFolder,
            'native_name'   => $this->nativeName,
            'english_name'  => $this->englishName,
            'direction'     => $this->direction,
            'charset'       => $this->charset,
            'fallback_tag'  => $this->fallbackTag,
            'is_enabled'    => $this->isEnabled,
            'is_default'    => $this->isDefault,
            'weight'        => $this->weight,
            'flag_image'    => $this->flagImage,
            'pack_version'  => $this->packVersion,
            'coverage'      => $this->coverage,
        ];
    }

    public function isRtl(): bool
    {
        return 'rtl' === $this->direction;
    }
}
