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
 * UserId -- immutable value object for XOOPS user identifiers.
 *
 * In XOOPS, uid=0 represents the anonymous (guest) user.
 * Registered users have uid > 0.
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class UserId implements \Stringable, \JsonSerializable
{
    public int $value;

    /**
     * @throws \InvalidArgumentException if value is negative
     */
    public function __construct(int $value)
    {
        if ($value < 0) {
            throw new \InvalidArgumentException(
                sprintf('UserId must be >= 0, got %d.', $value)
            );
        }
        $this->value = $value;
    }

    public static function fromInt(int $value): self
    {
        return new self($value);
    }

    /**
     * Create a UserId representing the anonymous (guest) user.
     */
    public static function anonymous(): self
    {
        return new self(0);
    }

    public function toInt(): int
    {
        return $this->value;
    }

    /**
     * Whether this is a registered user (uid > 0).
     */
    public function isRegistered(): bool
    {
        return $this->value > 0;
    }

    /**
     * Whether this is the anonymous/guest user (uid === 0).
     */
    public function isAnonymous(): bool
    {
        return $this->value === 0;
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
