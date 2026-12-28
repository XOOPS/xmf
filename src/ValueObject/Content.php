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
 * Content -- immutable value object for rich text content with format metadata.
 *
 * Supports HTML, plain text, and other formats. Provides word counting,
 * reading time estimation, and excerpt generation via strip_tags.
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class Content implements \Stringable, \JsonSerializable
{
    public string $value;
    public string $format;

    public function __construct(string $value, string $format = 'html')
    {
        $this->value = $value;
        $this->format = $format;
    }

    public static function fromString(string $value, string $format = 'html'): self
    {
        return new self($value, $format);
    }

    /**
     * Count words in the plain text representation.
     */
    public function wordCount(): int
    {
        $plain = $this->toPlainText();
        if (trim($plain) === '') {
            return 0;
        }
        return str_word_count($plain);
    }

    /**
     * Estimate reading time in minutes (rounded up, minimum 1 for non-empty).
     */
    public function readingTimeMinutes(int $wordsPerMinute = 200): int
    {
        $words = $this->wordCount();
        if ($words === 0) {
            return 0;
        }
        return (int) max(1, ceil($words / $wordsPerMinute));
    }

    /**
     * Generate a plain-text excerpt by stripping tags and truncating.
     */
    public function excerpt(int $maxLength = 200, string $suffix = '...'): string
    {
        $plain = $this->toPlainText();
        if (mb_strlen($plain) <= $maxLength) {
            return $plain;
        }
        return mb_substr($plain, 0, $maxLength) . $suffix;
    }

    /**
     * Strip all HTML tags and return plain text.
     */
    public function toPlainText(): string
    {
        return strip_tags($this->value);
    }

    public function length(): int
    {
        return mb_strlen($this->value);
    }

    public function isEmpty(): bool
    {
        return trim($this->value) === '';
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value && $this->format === $other->format;
    }

    public function getFormat(): string
    {
        return $this->format;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * @return array{value: string, format: string}
     */
    public function jsonSerialize(): array
    {
        return ['value' => $this->value, 'format' => $this->format];
    }
}
