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
 * Title -- immutable value object for validated, trimmed titles.
 *
 * Enforces non-empty (min 1 char) and max 255 chars after trimming.
 * Suitable for article titles, category names, and any short text label.
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class Title implements \Stringable, \JsonSerializable
{
    private const MAX_LENGTH = 255;

    public string $value;

    /**
     * @throws \InvalidArgumentException if the title is empty or exceeds 255 characters
     */
    public function __construct(string $value)
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Title must not be empty.');
        }
        if (mb_strlen($trimmed) > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(
                sprintf('Title must not exceed %d characters, got %d.', self::MAX_LENGTH, mb_strlen($trimmed))
            );
        }
        $this->value = $trimmed;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function length(): int
    {
        return mb_strlen($this->value);
    }

    /**
     * Return a truncated version of the title for display purposes.
     */
    public function truncate(int $maxLength, string $suffix = '...'): string
    {
        if (mb_strlen($this->value) <= $maxLength) {
            return $this->value;
        }
        return mb_substr($this->value, 0, $maxLength) . $suffix;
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
}
