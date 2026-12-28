<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Database;

use Xmf\Service\PureServiceInterface;

/**
 * Frozen pure-function library for use inside DataMigration::up().
 *
 * Every method is versioned (slugV1, normalizeUtf8V1, etc.) and MUST NEVER be
 * modified after release. If the algorithm needs to change, create a new version
 * (slugV2). This guarantees replay determinism: re-running a data migration
 * years later produces the exact same result.
 *
 * This class implements PureServiceInterface — it is deterministic, idempotent,
 * and has no side effects. PHPArkitect enforces no infrastructure dependencies.
 *
 * @tier     api
 */
final class MigrationInlineHelper implements PureServiceInterface
{
    /**
     * Generate a URL-safe slug from a title string.
     *
     * Algorithm: lowercase, trim, replace non-alphanumeric with hyphens,
     * collapse consecutive hyphens, strip leading/trailing hyphens.
     *
     * FROZEN — do not modify. Create slugV2() if a different algorithm is needed.
     */
    public static function slugV1(string $title): string
    {
        $slug = mb_strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = preg_replace('/-{2,}/', '-', $slug) ?? '';

        return trim($slug, '-');
    }

    /**
     * Normalize a string to Unicode NFC form and strip null bytes.
     *
     * FROZEN — do not modify. Create normalizeUtf8V2() if needed.
     */
    public static function normalizeUtf8V1(string $value): string
    {
        $value = str_replace("\0", '', $value);

        if (class_exists(\Normalizer::class)) {
            /** @var string|false $normalized */
            $normalized = \Normalizer::normalize($value, \Normalizer::FORM_C);

            return is_string($normalized) ? $normalized : $value;
        }

        return $value;
    }

    /**
     * Normalize a phone number by stripping all characters except digits and leading +.
     *
     * FROZEN — do not modify. Create normalizePhoneV2() if needed.
     */
    public static function normalizePhoneV1(string $phone): string
    {
        $phone = trim($phone);

        if ($phone === '') {
            return '';
        }

        $hasLeadingPlus = str_starts_with($phone, '+');
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';

        return $hasLeadingPlus ? '+' . $digits : $digits;
    }

    /**
     * Decode a JSON string, apply a transform callback, and re-encode.
     *
     * Returns the original string unchanged if JSON is malformed.
     *
     * FROZEN — do not modify. Create transformJsonFieldV2() if needed.
     *
     * @param callable(mixed): mixed $transform
     */
    public static function transformJsonFieldV1(string $json, callable $transform): string
    {
        $decoded = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $json;
        }

        $transformed = $transform($decoded);
        $encoded = json_encode($transformed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded !== false ? $encoded : $json;
    }
}
