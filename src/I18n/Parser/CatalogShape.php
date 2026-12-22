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

namespace Xmf\I18n\Parser;

/**
 * Shared shape validator for catalog data: normalises arbitrary decoded/
 * evaluated data down to array<string,string|array<string,string>>, dropping
 * anything that doesn't fit. Used by both {@see ArrayCatalogParser} (tooling)
 * and the runtime {@see \Xmf\I18n\Loader\FilesystemLoader}, so the two never
 * disagree on what a valid catalog looks like.
 *
 * @category  Xmf\I18n\Parser\CatalogShape
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class CatalogShape
{
    /**
     * @return array<string,string|array<string,string>> non-array input becomes [];
     *         non-string keys, non-string/array values, and non-string plural
     *         forms are dropped, and so is a plural map without any valid form.
     */
    public static function normalize(mixed $data): array
    {
        if (!is_array($data)) {
            return [];
        }

        $out = [];
        foreach ($data as $key => $value) {
            if (!is_string($key)) {
                continue;
            }
            if (is_string($value)) {
                $out[$key] = $value;
            } elseif (is_array($value)) {
                $map = [];
                foreach ($value as $cat => $form) {
                    if (is_string($cat) && is_string($form)) {
                        $map[$cat] = $form;
                    }
                }
                if ([] !== $map) { // no usable form: let the lookup go on
                    $out[$key] = $map;
                }
            }
        }

        return $out;
    }

    /** Is $data already exactly the normalized shape (nothing would be dropped)? */
    public static function isValid(mixed $data): bool
    {
        return $data === self::normalize($data);
    }
}
