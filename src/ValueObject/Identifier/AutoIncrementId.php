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

/**
 * AutoIncrementId -- immutable value object for database auto-increment identifiers.
 *
 * Value 0 means "not yet persisted" (new entity). Value > 0 means the entity
 * has been assigned an ID by the database. This mirrors XoopsObject::isNew().
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class AutoIncrementId implements \Stringable, \JsonSerializable
{
    public int $value;

    /**
     * @throws \InvalidArgumentException if value is negative
     */
    public function __construct(int $value)
    {
        if ($value < 0) {
            throw new \InvalidArgumentException(
                sprintf('AutoIncrementId must be >= 0, got %d.', $value)
            );
        }
        $this->value = $value;
    }

    /**
     * Create a new (not-yet-persisted) ID with value 0.
     */
    public static function new(): self
    {
        return new self(0);
    }

    public static function fromInt(int $value): self
    {
        return new self($value);
    }

    public function toInt(): int
    {
        return $this->value;
    }

    /**
     * Whether this ID represents a new, not-yet-persisted entity.
     */
    public function isNew(): bool
    {
        return $this->value === 0;
    }

    /**
     * Whether this ID has been assigned by the database.
     */
    public function isPersisted(): bool
    {
        return $this->value > 0;
    }

    /**
     * Return a new instance with the database-assigned ID.
     */
    public function withAssignedId(int $id): self
    {
        return new self($id);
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
