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

namespace Xmf\MultiTenancy;

/**
 * Immutable tenant identifier value object.
 *
 * Wraps a positive integer representing a tenant in a multi-tenant system.
 * Implements Stringable and JsonSerializable for seamless integration with
 * templates, logging, and API responses.
 *
 * @tier extended
 */
final readonly class TenantId implements \Stringable, \JsonSerializable
{
    public int $value;

    public function __construct(int $value)
    {
        if ($value < 1) {
            throw new \InvalidArgumentException('Tenant ID must be positive');
        }
        $this->value = $value;
    }

    public static function fromInt(int $value): self
    {
        return new self($value);
    }

    /**
     * Return the default tenant (ID = 1), used for single-tenant installations.
     */
    public static function default(): self
    {
        return new self(1);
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
