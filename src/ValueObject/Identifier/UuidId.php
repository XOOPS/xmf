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

namespace Xmf\ValueObject\Identifier;

use Xmf\Uuid;

/**
 * UuidId -- immutable value object wrapping a validated UUID v4 string.
 *
 * Delegates generation to Xmf\Uuid::generate() for consistency
 * with the existing XMF UUID infrastructure.
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class UuidId implements \Stringable, \JsonSerializable
{
    private const UUID_V4_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    private string $value;

    /**
     * @throws \InvalidArgumentException if the string is not a valid UUID v4
     */
    public function __construct(string $value)
    {
        $normalized = strtolower($value);
        if (!preg_match(self::UUID_V4_PATTERN, $normalized)) {
            throw new \InvalidArgumentException("Invalid UUID v4: {$value}");
        }
        $this->value = $normalized;
    }

    /**
     * Generate a new UUID v4 identifier.
     */
    public static function generate(): self
    {
        return new self(Uuid::generate());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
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
