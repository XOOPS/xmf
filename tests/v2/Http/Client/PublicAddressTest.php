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

namespace Xmf\Test\Http\Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xmf\Http\Client\PublicAddress;

#[CoversClass(PublicAddress::class)]
final class PublicAddressTest extends TestCase
{
    /** @return iterable<array{string, bool}> */
    public static function addresses(): iterable
    {
        foreach (['8.8.8.8', '93.184.216.34', '223.255.255.1', '2606:4700:4700::1111', '2a00:1450:4001:81b::200e', '::ffff:8.8.8.8', '64:ff9b::808:808', '2002:808:808::1'] as $address) {
            yield $address => [$address, true];
        }
        foreach (
            [
            '', 'example.org', '127.0.0.1', '127.9.9.9', '0.0.0.0', '10.0.0.1', '172.16.0.1', '172.31.255.255', '192.168.1.1',
            '169.254.169.254', '100.64.0.1', '192.0.0.1', '192.0.2.1', '198.18.0.1', '198.51.100.1', '203.0.113.1', '224.0.0.1', '240.0.0.1', '255.255.255.255',
            '::', '::1', 'fe80::1', 'fc00::1', 'fd00:ec2::254', 'ff02::1', '2001:db8::1', '2001:0:4136:e378:8000:63bf:3fff:fdd2',
            '::ffff:127.0.0.1', '::ffff:a00:1', '::127.0.0.1', '64:ff9b::7f00:1', '64:ff9b:1::1', '2002:7f00:1::1', '2002:a00:1::1',
            ] as $address
        ) {
            yield $address => [$address, false];
        }
    }

    #[DataProvider('addresses')]
    public function testOnlyPublicAddressesPass(string $address, bool $public): void
    {
        self::assertSame($public, PublicAddress::check($address));
    }
}
