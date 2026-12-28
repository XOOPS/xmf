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
 * IpAddress — immutable value object for validated IPv4/IPv6 addresses.
 *
 * Useful for: audit logging, security events, rate limiting, access control.
 * XMF's AuditTrailTrait and access logs benefit from a validated IP type
 * rather than raw strings that might contain "unknown" or malformed values.
 *
 * Usage:
 *   $ip = new IpAddress('192.168.1.1');
 *   echo $ip->version();  // 4
 *   echo $ip->isPrivate(); // true
 *
 *   $ip6 = new IpAddress('::1');
 *   echo $ip6->isLoopback(); // true
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class IpAddress implements \Stringable, \JsonSerializable
{
    public const VERSION_4 = 4;
    public const VERSION_6 = 6;

    private int $version;

    /**
     * @throws \InvalidArgumentException if the IP address is not valid
     */
    public function __construct(public string $address)
    {
        if (filter_var($address, \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV4) !== false) {
            $this->version = self::VERSION_4;
        } elseif (filter_var($address, \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV6) !== false) {
            $this->version = self::VERSION_6;
        } else {
            throw new \InvalidArgumentException("Invalid IP address: {$address}");
        }
    }

    /**
     * Create from string, returning null on invalid input.
     */
    public static function tryFrom(string $address): ?self
    {
        try {
            return new self($address);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /**
     * Create from the current request's REMOTE_ADDR.
     */
    public static function fromRequest(): ?self
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        return $ip !== null ? self::tryFrom($ip) : null;
    }

    public function version(): int
    {
        return $this->version;
    }
    public function isV4(): bool
    {
        return $this->version === self::VERSION_4;
    }
    public function isV6(): bool
    {
        return $this->version === self::VERSION_6;
    }

    /** Whether this is a private/reserved address (RFC 1918 for IPv4) */
    public function isPrivate(): bool
    {
        return filter_var(
            $this->address,
            \FILTER_VALIDATE_IP,
            \FILTER_FLAG_NO_PRIV_RANGE | \FILTER_FLAG_NO_RES_RANGE,
        ) === false;
    }

    /** Whether this is a loopback address (127.0.0.0/8 or ::1) */
    public function isLoopback(): bool
    {
        if ($this->isV4()) {
            return str_starts_with($this->address, '127.');
        }
        return $this->address === '::1';
    }

    public function equals(self $other): bool
    {
        return $this->address === $other->address;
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
