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
 * PositiveInteger -- immutable value object enforcing a strictly positive integer (> 0).
 *
 * Useful for counts, quantities, page numbers, and other domain values
 * that must never be zero or negative.
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class PositiveInteger implements \Stringable, \JsonSerializable
{
    public int $value;

    /**
     * @throws \InvalidArgumentException if value is not > 0
     */
    public function __construct(int $value)
    {
        if ($value <= 0) {
            throw new \InvalidArgumentException(
                sprintf('Value must be a positive integer, got %d.', $value)
            );
        }
        $this->value = $value;
    }

    public static function fromInt(int $value): self
    {
        return new self($value);
    }

    public function toInt(): int
    {
        return $this->value;
    }

    public function add(self $other): self
    {
        return new self($this->value + $other->value);
    }

    /**
     * @throws \InvalidArgumentException if result would not be positive
     */
    public function subtract(self $other): self
    {
        return new self($this->value - $other->value);
    }

    /**
     * @throws \InvalidArgumentException if factor is not positive
     */
    public function multiply(int $factor): self
    {
        if ($factor <= 0) {
            throw new \InvalidArgumentException(
                sprintf('Factor must be positive, got %d.', $factor)
            );
        }
        return new self($this->value * $factor);
    }

    public function increment(): self
    {
        return new self($this->value + 1);
    }

    /**
     * @throws \InvalidArgumentException if result would not be positive
     */
    public function decrement(): self
    {
        return new self($this->value - 1);
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->value > $other->value;
    }

    public function isLessThan(self $other): bool
    {
        return $this->value < $other->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }

    public function jsonSerialize(): int
    {
        return $this->value;
    }
}
