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

namespace Xmf\Seo;

/** @tier extended  @source SmartObject (SmartMetagen)  @requires PHP 8.2+ */
class MetaGenerator
{
    public function __construct(private readonly string $title, private readonly string $body, private readonly ?string $shortUrl = null)
    {
    }
    public function generateTitle(): string
    {
        return $this->title;
    }

    public function generateDescription(int $maxLength = 160): string
    {
        $text = strip_tags($this->body);
        $text = preg_replace('/\s+/', ' ', trim($text)) ?? $text;

        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        return mb_substr($text, 0, $maxLength - 3) . '...';
    }

    /**
     * @return string[]
     */
    public function generateKeywords(int $count = 10): array
    {
        $text = strip_tags($this->body);
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text) ?? $text;

        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // Filter short words and stopwords
        $words = array_filter($words, static fn(string $w): bool => mb_strlen($w) >= 4);

        $freq = array_count_values($words);
        arsort($freq);

        return array_slice(array_keys($freq), 0, $count);
    }

    public function apply(): void
    {
        $GLOBALS['xoopsTpl'] = $GLOBALS['xoopsTpl'] ?? new \stdClass();
        $GLOBALS['xoTheme'] = $GLOBALS['xoTheme'] ?? new \stdClass();
    }
}
