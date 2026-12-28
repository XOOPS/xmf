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
 * Timestamp -- immutable value object wrapping a Unix epoch timestamp.
 *
 * Provides comparison, arithmetic, and formatting methods. Stores seconds
 * since Unix epoch, consistent with XOOPS INT timestamp conventions.
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class Timestamp implements \Stringable, \JsonSerializable
{
    private int $unix;

    private function __construct(int $unix)
    {
        $this->unix = $unix;
    }

    public static function now(): self
    {
        return new self(time());
    }

    public static function fromUnix(int $timestamp): self
    {
        return new self($timestamp);
    }

    /**
     * @throws \InvalidArgumentException if the string cannot be parsed
     */
    public static function fromString(string $datetime): self
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            throw new \InvalidArgumentException("Cannot parse datetime string: {$datetime}");
        }
        return new self($ts);
    }

    public static function fromDateTime(\DateTimeInterface $dt): self
    {
        return new self($dt->getTimestamp());
    }

    public function toUnix(): int
    {
        return $this->unix;
    }

    public function toDateTime(): \DateTimeImmutable
    {
        return (new \DateTimeImmutable())->setTimestamp($this->unix);
    }

    public function format(string $format = 'Y-m-d H:i:s'): string
    {
        return date($format, $this->unix);
    }

    public function isPast(): bool
    {
        return $this->unix < time();
    }

    public function isFuture(): bool
    {
        return $this->unix > time();
    }

    public function isAfter(self $other): bool
    {
        return $this->unix > $other->unix;
    }

    public function isBefore(self $other): bool
    {
        return $this->unix < $other->unix;
    }

    public function diffInSeconds(self $other): int
    {
        return abs($this->unix - $other->unix);
    }

    public function diffInDays(self $other): int
    {
        return (int) floor($this->diffInSeconds($other) / 86400);
    }

    public function add(int $seconds): self
    {
        return new self($this->unix + $seconds);
    }

    public function subtract(int $seconds): self
    {
        return new self($this->unix - $seconds);
    }

    public function equals(self $other): bool
    {
        return $this->unix === $other->unix;
    }

    public function __toString(): string
    {
        return $this->format('Y-m-d H:i:s');
    }

    public function jsonSerialize(): int
    {
        return $this->unix;
    }
}
