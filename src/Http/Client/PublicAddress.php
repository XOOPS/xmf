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

namespace Xmf\Http\Client;

/**
 * Tells whether an IP address belongs to the public internet.
 *
 * Everything else is refused: the own computer, private and link-local networks (also the
 * address where cloud servers offer their credentials), multicast, documentation ranges,
 * and IPv6 addresses that carry such an IPv4 address.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final class PublicAddress
{
    /** IPv6 ranges with an IPv4 address inside: first bytes => position of the IPv4 address */
    private const EMBEDDED = [
        "\0\0\0\0\0\0\0\0\0\0\xff\xff"     => 12, // ::ffff:0:0/96  IPv4-mapped
        "\0\0\0\0\0\0\0\0\0\0\0\0"         => 12, // ::/96          IPv4-compatible
        "\0\x64\xff\x9b\0\0\0\0\0\0\0\0"   => 12, // 64:ff9b::/96   NAT64
        "\x20\x02"                         => 2,  // 2002::/16      6to4
    ];

    public static function check(string $address): bool
    {
        $bytes = filter_var($address, FILTER_VALIDATE_IP) !== false ? inet_pton($address) : false;
        if ($bytes === false) {
            return false;
        }
        if (strlen($bytes) === 4) {
            // 224.0.0.0/4 (multicast) and above are not covered by the filter in all versions.
            return ord($bytes[0]) < 224
                && filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) !== false;
        }
        foreach (self::EMBEDDED as $prefix => $position) {
            if (str_starts_with($bytes, $prefix)) {
                return self::check((string) inet_ntop(substr($bytes, $position, 4)));
            }
        }

        // Only 2000::/3 is handed out for public use; the filter leaves out the special parts of it.
        return (ord($bytes[0]) & 0xe0) === 0x20
            && filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | FILTER_FLAG_GLOBAL_RANGE) !== false;
    }
}
