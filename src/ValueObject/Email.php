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
final readonly class Email implements \Stringable, \JsonSerializable
{
    public string $address;

    public function __construct(string $address)
    {
        if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException("Invalid email address: {$address}");
        }
        $this->address = $address;
    }

    public function domain(): string
    {
        return substr($this->address, strrpos($this->address, '@') + 1);
    }
    public function __toString(): string
    {
        return $this->address;
    }
    public function jsonSerialize(): string
    {
        return $this->address;
    }
}
