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

/** @tier extended  @requires PHP 8.4+ */
final readonly class Status implements \Stringable, \JsonSerializable
{
    public function __construct(public \BackedEnum $value)
    {
    }
    public function is(\BackedEnum $other): bool
    {
        return $this->value === $other;
    }
    public function label(): string
    {
        if (method_exists($this->value, 'label')) {
            return $this->value->label();
        }

        return $this->value->name;
    }
    public function __toString(): string
    {
        return (string) $this->value->value;
    }
    public function jsonSerialize(): int|string
    {
        return $this->value->value;
    }
}
