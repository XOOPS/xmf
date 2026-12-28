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

use Xmf\Ulid;

/**
 * UlidId -- immutable value object wrapping a validated ULID string.
 *
 * ULIDs are 26-character Crockford base32 encoded identifiers that are
 * lexicographically sortable and contain an embedded millisecond timestamp.
 * Delegates generation to Xmf\Ulid::generate().
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class UlidId implements \Stringable, \JsonSerializable
{
    private string $value;

    /**
     * @throws \InvalidArgumentException if the string is not a valid ULID
     */
    public function __construct(string $value)
    {
        $normalized = strtoupper($value);
        if (!Ulid::isValid($normalized)) {
            throw new \InvalidArgumentException("Invalid ULID: {$value}");
        }
        $this->value = $normalized;
    }

    /**
     * Generate a new ULID identifier.
     */
    public static function generate(): self
    {
        return new self(Ulid::generate());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    /**
     * Extract the Unix timestamp in milliseconds from the ULID.
     */
    public function getTimestamp(): int
    {
        return Ulid::decodeTime($this->value);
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
