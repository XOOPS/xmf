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

namespace Xmf\ValueObject;

/**
 * Slug — URL-safe string value object for SEO-friendly identifiers.
 *
 * Converts arbitrary UTF-8 text into a lowercase, hyphen-separated,
 * ASCII-safe string suitable for URLs. Works with XMF's SeoFieldsTrait
 * and Metagen for generating clean module URLs.
 *
 * Usage:
 *   $slug = Slug::fromText('Hello World! Café ☕');
 *   echo $slug;  // 'hello-world-cafe'
 *
 *   $slug = new Slug('my-article-title');  // pre-validated
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class Slug implements \Stringable, \JsonSerializable
{
    /** Only lowercase letters, digits, and hyphens; no leading/trailing hyphens */
    private const VALID_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * @throws \InvalidArgumentException if the slug contains invalid characters
     */
    public function __construct(public string $value)
    {
        if ($value === '' || !preg_match(self::VALID_PATTERN, $value)) {
            throw new \InvalidArgumentException(
                "Invalid slug: '{$value}'. Must be lowercase alphanumeric with hyphens."
            );
        }
    }

    /**
     * Generate a slug from arbitrary text.
     *
     * Handles UTF-8 transliteration (café → cafe), strips non-alphanumeric
     * characters, collapses multiple hyphens, and trims.
     */
    public static function fromText(string $text, int $maxLength = 200): self
    {
        // Transliterate UTF-8 to ASCII (best effort)
        $slug = self::transliterate($text);

        // Lowercase
        $slug = strtolower($slug);

        // Replace non-alphanumeric with hyphens
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';

        // Collapse multiple hyphens and trim
        $slug = preg_replace('/-+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        // Truncate to max length at a word boundary
        if (strlen($slug) > $maxLength) {
            $slug = substr($slug, 0, $maxLength);
            $slug = rtrim($slug, '-');
        }

        if ($slug === '') {
            // Fallback for completely non-ASCII input
            $slug = 'untitled-' . bin2hex(random_bytes(4));
        }

        return new self($slug);
    }

    /**
     * Generate a slug from a title using Metagen's battle-tested SEO algorithm.
     *
     * Metagen::generateSeoTitle() handles Unicode word splitting, stop-word
     * removal, and special character normalization — all tuned for XOOPS
     * content modules over 20+ years. This method wraps that output in a
     * typed Slug value object with additional lowercasing and validation.
     *
     * Use this when your source text is a page/article title.
     * Use fromText() when your source is arbitrary user input.
     *
     * @param string $title  The human-readable title (e.g. "Top 10 XOOPS Modules for 2025")
     * @param string $extension  Optional extension (e.g. '.html') — passed through to Metagen
     *
     * @see \Xmf\Metagen::generateSeoTitle()  The underlying algorithm
     */
    public static function fromTitle(string $title, string $extension = ''): self
    {
        $seoTitle = \Xmf\Metagen::generateSeoTitle($title, $extension);

        // Metagen preserves case and may produce empty for short/stopword-only titles
        if ($seoTitle === '') {
            return self::fromText($title);
        }

        // Lowercase for URL consistency (Metagen preserves original case)
        $slug = strtolower($seoTitle);

        // Strip any extension before validation — extension goes after the slug in URLs
        if ($extension !== '' && str_ends_with($slug, strtolower($extension))) {
            $slug = substr($slug, 0, -strlen($extension));
            $slug = rtrim($slug, '-');
        }

        try {
            return new self($slug);
        } catch (\InvalidArgumentException) {
            // Metagen produced something with non-ASCII chars — fall back to transliteration
            return self::fromText($title);
        }
    }

    /**
     * Create from text, returning null if the result would be empty.
     */
    public static function tryFromText(string $text): ?self
    {
        try {
            return self::fromText($text);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /** Append a numeric suffix for uniqueness (e.g. 'my-article' → 'my-article-2') */
    public function withSuffix(int $n): self
    {
        return new self($this->value . '-' . $n);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
    public function jsonSerialize(): string
    {
        return $this->value;
    }

    /**
     * Best-effort ASCII transliteration of UTF-8 text.
     *
     * Uses iconv if available, falls back to a basic replacement map.
     */
    private static function transliterate(string $text): string
    {
        if (function_exists('transliterator_transliterate')) {
            $result = \transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);
            if ($result !== false) {
                return $result;
            }
        }

        if (function_exists('iconv')) {
            $result = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($result !== false) {
                return $result;
            }
        }

        // Fallback: basic Latin accent map
        $map = [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'ñ' => 'n', 'ç' => 'c', 'ß' => 'ss', 'ø' => 'o',
        ];
        return strtr($text, $map);
    }
}
