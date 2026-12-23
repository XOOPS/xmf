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

/**
 * Single-pass `{name}` placeholder substitution. No filter pipeline
 * (`|upper` etc.) — that is not part of the frozen 2.8.0 contract. Never
 * escapes; callers own output encoding for their rendering context.
 *
 * @category  Xmf\I18n\Format\Interpolator
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class Interpolator
{
    /**
     * Replace every `{name}` token present in $params; unknown tokens are
     * left untouched.
     *
     * @param array<string,mixed> $params
     */
    public function interpolate(string $template, array $params): string
    {
        $result = preg_replace_callback(
            '/\{([A-Za-z0-9_]+)\}/',
            static function (array $m) use ($params): string {
                $key = $m[1];
                if (!array_key_exists($key, $params)) {
                    return $m[0];
                }

                $value = $params[$key];
                if (null === $value) {
                    return '';
                }

                try {
                    if (is_array($value)) {
                        return implode(', ', array_filter($value, 'is_scalar'));
                    }
                    if (is_scalar($value) || $value instanceof \Stringable) {
                        return (string) $value;
                    }
                } catch (\Throwable) {
                    // A throwing Stringable::__toString() must never break
                    // interpolation — leave the token untouched instead.
                    return $m[0];
                }

                return $m[0];
            },
            $template
        );

        return $result ?? $template;
    }

    /**
     * List every `{name}` token present in $template, in order (duplicates kept).
     *
     * @return list<string>
     */
    public static function placeholders(string $template): array
    {
        preg_match_all('/\{([A-Za-z0-9_]+)\}/', $template, $matches);

        return $matches[1];
    }
}
